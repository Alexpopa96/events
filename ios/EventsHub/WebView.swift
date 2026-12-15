import SwiftUI
import WebKit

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

        let web = WKWebView(frame: .zero, configuration: config)
        web.navigationDelegate = context.coordinator
        web.uiDelegate = context.coordinator
        web.allowsBackForwardNavigationGestures = true
        web.scrollView.contentInsetAdjustmentBehavior = .never   // pagina folosește viewport-fit=cover
        web.scrollView.bounces = true
        web.backgroundColor = UIColor(named: "LaunchBackground")
        web.isOpaque = false
        if #available(iOS 16.4, *) { web.isInspectable = true }

        let refresh = UIRefreshControl()
        refresh.addTarget(context.coordinator, action: #selector(Coordinator.pullToRefresh(_:)), for: .valueChanged)
        web.scrollView.refreshControl = refresh

        context.coordinator.observe(web)
        model.webView = web
        web.load(URLRequest(url: Config.baseURL))
        return web
    }

    func updateUIView(_ uiView: WKWebView, context: Context) {}

    final class Coordinator: NSObject, WKNavigationDelegate, WKUIDelegate {
        let model: WebModel
        private var observation: NSKeyValueObservation?

        init(_ model: WebModel) { self.model = model }

        func observe(_ web: WKWebView) {
            observation = web.observe(\.estimatedProgress, options: .new) { [weak self] web, _ in
                DispatchQueue.main.async { self?.model.progress = web.estimatedProgress }
            }
        }

        @objc func pullToRefresh(_ sender: UIRefreshControl) {
            model.webView?.reload()
        }

        // MARK: Navigation

        func webView(_ webView: WKWebView, decidePolicyFor action: WKNavigationAction,
                     decisionHandler: @escaping (WKNavigationActionPolicy) -> Void) {
            guard let url = action.request.url else { return decisionHandler(.allow) }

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

        private func isInternal(_ host: String) -> Bool {
            host == Config.host || host.hasSuffix("." + Config.host)
        }

        func webView(_ webView: WKWebView, didStartProvisionalNavigation navigation: WKNavigation!) {
            model.isLoading = true
        }

        func webView(_ webView: WKWebView, didFinish navigation: WKNavigation!) {
            model.isLoading = false
            model.failed = false
            webView.scrollView.refreshControl?.endRefreshing()
        }

        func webView(_ webView: WKWebView, didFail navigation: WKNavigation!, withError error: Error) { fail(webView, error) }
        func webView(_ webView: WKWebView, didFailProvisionalNavigation navigation: WKNavigation!, withError error: Error) { fail(webView, error) }

        private func fail(_ webView: WKWebView, _ error: Error) {
            model.isLoading = false
            webView.scrollView.refreshControl?.endRefreshing()
            if (error as NSError).code == NSURLErrorCancelled { return }
            model.failed = true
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
