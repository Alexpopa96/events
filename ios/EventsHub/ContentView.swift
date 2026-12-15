import SwiftUI

struct ContentView: View {
    @StateObject private var model = WebModel()

    var body: some View {
        ZStack {
            Color("LaunchBackground")
            WebView(model: model)
                .opacity(model.failed ? 0 : 1)

            if model.isLoading && !model.failed {
                VStack { ProgressView(value: model.progress).tint(.accentColor); Spacer() }
                    .allowsHitTesting(false)
            }
            if model.failed {
                VStack(spacing: 16) {
                    Image(systemName: "wifi.slash").font(.system(size: 44)).foregroundColor(.accentColor)
                    Text("Nu ai conexiune la internet").font(.headline)
                    Button("Încearcă din nou") { model.reload() }
                        .buttonStyle(.borderedProminent)
                }
            }
        }
    }
}
