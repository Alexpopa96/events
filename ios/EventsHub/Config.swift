import Foundation

enum Config {
    static let scheme = Bundle.main.object(forInfoDictionaryKey: "AppScheme") as? String ?? "https"
    static let host = Bundle.main.object(forInfoDictionaryKey: "AppHost") as? String ?? "localhost"
    static var baseURL: URL { URL(string: "\(scheme)://\(host)/")! }

    /// Suffix added to the user agent so the server can tell the native shell apart
    /// (e.g. `request()->header('User-Agent')` contains "EventsHubApp").
    static let userAgentSuffix = "EventsHubApp/1.0"
}
