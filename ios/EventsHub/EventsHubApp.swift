import SwiftUI

@main
struct EventsHubApp: App {
    var body: some Scene {
        WindowGroup {
            ContentView()
                // Și tastatura: redimensionarea webview-ului la apariția ei dădea o secundă de ecran alb.
                // Pagina urmărește singură zona vizibilă (visualViewport), ca în Safari.
                .ignoresSafeArea()
                .background(Color("LaunchBackground").ignoresSafeArea())
        }
    }
}
