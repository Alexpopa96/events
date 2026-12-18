import SwiftUI
import WebKit
import AuthenticationServices

final class WebModel: ObservableObject {
    @Published var isLoading = true
    @Published var progress = 0.0
    @Published var failed = false
    weak var webView: WKWebView?

    func reload() {
        failed = false
        if webView?.url == nil { webView?.load(URLRequest(url: Config.baseURL)) } else { webView?.reload() }
    }
}

struct WebView: UIViewRepresentable {
    let model: WebModel

    func makeCoordinator() -> Coordinator { Coordinator(model) }

    func makeUIView(context: Context) -> WKWebView {
        let config = WKWebViewConfiguration()
        config.websiteDataStore = .default()            // cookies / sesiune persistente
        config.allowsInlineMediaPlayback = true
        config.applicationNameForUserAgent = Config.userAgentSuffix
        config.userContentController.addUserScript(
            WKUserScript(source: Self.keyboardLockScript, injectionTime: .atDocumentEnd, forMainFrameOnly: true))
        config.userContentController.add(context.coordinator, name: "keyboardLock")
        config.userContentController.addUserScript(
            WKUserScript(source: Self.noZoomScript, injectionTime: .atDocumentEnd, forMainFrameOnly: true))

        let web = WKWebView(frame: .zero, configuration: config)
        web.navigationDelegate = context.coordinator
        web.uiDelegate = context.coordinator
        web.allowsBackForwardNavigationGestures = true
        web.scrollView.contentInsetAdjustmentBehavior = .never   // pagina folosește viewport-fit=cover
        web.scrollView.bounces = false             // fără „elastic”: nu rămâne alb deasupra paginii
        web.scrollView.delegate = context.coordinator
        web.backgroundColor = UIColor(named: "LaunchBackground")
        web.isOpaque = false
        if #available(iOS 16.4, *) { web.isInspectable = true }

        context.coordinator.observe(web)
        model.webView = web
        web.load(URLRequest(url: Config.baseURL))
        return web
    }

    func updateUIView(_ uiView: WKWebView, context: Context) {}

    /// Aplicația se poartă ca una nativă: fără zoom cu două degete sau dublu tap.
    /// Doar aici; în browser site-ul rămâne mărit la nevoie.
    private static let noZoomScript = """
    document.querySelector('meta[name="viewport"]')?.setAttribute('content',
        'width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no, viewport-fit=cover');
    """

    /// La focus pe un câmp de text: ascunde bara de jos și, dacă acel câmp e în
    /// jumătatea de sus a ecranului, nu lasă iOS să deruleze pagina degeaba.
    private static let keyboardLockScript = """
    (() => {
        const post = (v) => window.webkit.messageHandlers.keyboardLock.postMessage(v);
        const typing = (el) => !!el && el.matches(
            'textarea, [contenteditable="true"], input:not([type=checkbox]):not([type=radio]):not([type=range]):not([type=file]):not([type=button]):not([type=submit])');
        document.addEventListener('focusin', (e) => {
            if (!typing(e.target)) return;
            document.documentElement.classList.add('keyboard-open');
            // Un chat pe tot ecranul își face singur loc pentru tastatură: fereastra nu se derulează deloc.
            post(document.body.classList.contains('chat-open') ? 'top'
                : e.target.getBoundingClientRect().bottom < window.innerHeight * 0.55);
        });
        document.addEventListener('focusout', () => setTimeout(() => {
            if (typing(document.activeElement)) return;
            document.documentElement.classList.remove('keyboard-open');
            post(false);
        }, 50));
    })();
    """

    final class Coordinator: NSObject, WKNavigationDelegate, WKUIDelegate, UIScrollViewDelegate, WKScriptMessageHandler, ASWebAuthenticationPresentationContextProviding {
        let model: WebModel
        private var observation: NSKeyValueObservation?

        init(_ model: WebModel) { self.model = model }

        /// Spune paginii cât ocupă tastatura chiar când începe să se miște (visualViewport află abia la final),
        /// ca un chat să poată urca odată cu ea.
        @objc private func keyboardWillChange(_ note: Notification) {
            guard let web = model.webView, let window = web.window,
                  let end = note.userInfo?[UIResponder.keyboardFrameEndUserInfoKey] as? CGRect else { return }
            let top = web.convert(end, from: window.screen.coordinateSpace).minY
            let height = max(0, web.bounds.maxY - top)
            web.evaluateJavaScript("window.dispatchEvent(new CustomEvent('native-keyboard', { detail: \(height) }))")
        }

        func observe(_ web: WKWebView) {
            NotificationCenter.default.addObserver(self, selector: #selector(keyboardWillChange),
                                                   name: UIResponder.keyboardWillChangeFrameNotification, object: nil)
            observation = web.observe(\.estimatedProgress, options: .new) { [weak self] web, _ in
                DispatchQueue.main.async { self?.model.progress = web.estimatedProgress }
            }
        }

        // MARK: Tastatură

        private var lockedOffset: CGFloat?

        func userContentController(_ controller: WKUserContentController, didReceive message: WKScriptMessage) {
            if message.body as? String == "top" {
                lockedOffset = 0
                model.webView?.scrollView.contentOffset.y = 0
                return
            }
            lockedOffset = (message.body as? Bool ?? false) ? model.webView?.scrollView.contentOffset.y : nil
        }

        func scrollViewDidScroll(_ scrollView: UIScrollView) {
            if let y = lockedOffset, !scrollView.isTracking, !scrollView.isDecelerating, scrollView.contentOffset.y > max(y, 0) {
                scrollView.contentOffset.y = max(y, 0)
            }
        }

        // Dacă utilizatorul derulează singur, îl lăsăm.
        func scrollViewWillBeginDragging(_ scrollView: UIScrollView) {
            lockedOffset = nil
        }

        // MARK: Navigation

        func webView(_ webView: WKWebView, decidePolicyFor action: WKNavigationAction,
                     decisionHandler: @escaping (WKNavigationActionPolicy) -> Void) {
            guard let url = action.request.url else { return decisionHandler(.allow) }

            // Google login: Google refuză webview-uri încorporate -> sesiune de browser de sistem.
            if url.path == "/auth/google/redirect", isInternal(url.host ?? ""), !url.absoluteString.contains("app=1") {
                startGoogleLogin(in: webView)
                return decisionHandler(.cancel)
            }
            // tel:, mailto:, maps etc. -> aplicația potrivită
            if let scheme = url.scheme, !["http", "https", "about", "blob", "data"].contains(scheme) {
                UIApplication.shared.open(url)
                return decisionHandler(.cancel)
            }
            // Domenii externe (în afara aplicației) -> Safari. Google OAuth rămâne în webview-ul de mai jos.
            if action.navigationType == .linkActivated, let host = url.host, !isInternal(host) {
                UIApplication.shared.open(url)
                return decisionHandler(.cancel)
            }
            decisionHandler(.allow)
        }

        private var authSession: ASWebAuthenticationSession?

        private func startGoogleLogin(in webView: WKWebView) {
            let start = Config.baseURL.appendingPathComponent("auth/google/redirect")
            var comps = URLComponents(url: start, resolvingAgainstBaseURL: false)!
            comps.queryItems = [URLQueryItem(name: "app", value: "1")]
            let session = ASWebAuthenticationSession(url: comps.url!, callbackURLScheme: "eventshub") { [weak webView] callback, _ in
                guard let callback,
                      let token = URLComponents(url: callback, resolvingAgainstBaseURL: false)?
                        .queryItems?.first(where: { $0.name == "token" })?.value else { return }
                var login = URLComponents(url: Config.baseURL.appendingPathComponent("auth/google/app-login"),
                                          resolvingAgainstBaseURL: false)!
                login.queryItems = [URLQueryItem(name: "token", value: token)]
                webView?.load(URLRequest(url: login.url!))
            }
            session.presentationContextProvider = self
            session.prefersEphemeralWebBrowserSession = false
            authSession = session
            session.start()
        }

        private func isInternal(_ host: String) -> Bool {
            // Config.host poate include portul (ex. 192.168.0.10:8000), URL.host nu.
            let appHost = Config.baseURL.host ?? Config.host
            return host == appHost || host.hasSuffix("." + appHost)
        }

        func webView(_ webView: WKWebView, didStartProvisionalNavigation navigation: WKNavigation!) {
            model.isLoading = true
        }

        func webView(_ webView: WKWebView, didFinish navigation: WKNavigation!) {
            model.isLoading = false
            model.failed = false
        }

        func webView(_ webView: WKWebView, didFail navigation: WKNavigation!, withError error: Error) { fail(webView, error) }
        func webView(_ webView: WKWebView, didFailProvisionalNavigation navigation: WKNavigation!, withError error: Error) { fail(webView, error) }

        private func fail(_ webView: WKWebView, _ error: Error) {
            model.isLoading = false
            if (error as NSError).code == NSURLErrorCancelled { return }
            model.failed = true
        }

        func presentationAnchor(for session: ASWebAuthenticationSession) -> ASPresentationAnchor {
            UIApplication.shared.connectedScenes.compactMap { ($0 as? UIWindowScene)?.keyWindow }.first ?? ASPresentationAnchor()
        }

        // MARK: UI (target=_blank, alert/confirm)

        func webView(_ webView: WKWebView, createWebViewWith configuration: WKWebViewConfiguration,
                     for action: WKNavigationAction, windowFeatures: WKWindowFeatures) -> WKWebView? {
            if action.targetFrame == nil, let url = action.request.url {
                if let host = url.host, isInternal(host) { webView.load(action.request) }
                else { UIApplication.shared.open(url) }
            }
            return nil
        }

        func webView(_ webView: WKWebView, runJavaScriptAlertPanelWithMessage message: String,
                     initiatedByFrame frame: WKFrameInfo, completionHandler: @escaping () -> Void) {
            present(message, actions: [("OK", .default, { completionHandler() })])
        }

        func webView(_ webView: WKWebView, runJavaScriptConfirmPanelWithMessage message: String,
                     initiatedByFrame frame: WKFrameInfo, completionHandler: @escaping (Bool) -> Void) {
            present(message, actions: [("Anulează", .cancel, { completionHandler(false) }),
                                       ("OK", .default, { completionHandler(true) })])
        }

        private func present(_ message: String, actions: [(String, UIAlertAction.Style, () -> Void)]) {
            let alert = UIAlertController(title: nil, message: message, preferredStyle: .alert)
            actions.forEach { t, s, h in alert.addAction(UIAlertAction(title: t, style: s) { _ in h() }) }
            UIApplication.shared.connectedScenes
                .compactMap { ($0 as? UIWindowScene)?.keyWindow?.rootViewController }.first?
                .present(alert, animated: true)
        }
    }
}
