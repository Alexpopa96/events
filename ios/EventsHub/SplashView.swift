import SwiftUI

/// Ecranul animat de la pornire, peste webview cât timp se încarcă prima pagină.
struct SplashView: View {
    @State private var appeared = false
    @State private var pulsing = false

    private let violet = Color(red: 0.45, green: 0.09, blue: 0.93)
    private let blue = Color(red: 0.05, green: 0.33, blue: 0.80)

    private var gradient: LinearGradient {
        LinearGradient(colors: [blue, violet], startPoint: .leading, endPoint: .trailing)
    }

    var body: some View {
        ZStack {
            Color("LaunchBackground")
            glow(violet, x: 130, y: -300)
            glow(blue, x: -140, y: 320)

            VStack(spacing: 24) {
                Image("SplashLogo")
                    .resizable()
                    .scaledToFit()
                    .frame(width: 152, height: 152)
                    .clipShape(RoundedRectangle(cornerRadius: 36, style: .continuous))
                    .shadow(color: violet.opacity(0.28), radius: 28, y: 14)
                    .scaleEffect(appeared ? 1 : 0.6)
                    .opacity(appeared ? 1 : 0)

                VStack(spacing: 8) {
                    Text("EventsHub")
                        .font(.system(size: 34, weight: .bold, design: .rounded))
                        .foregroundStyle(gradient)
                    Text("Evenimentul tău, într-un singur loc")
                        .font(.subheadline)
                        .foregroundColor(.black.opacity(0.55))
                }
                .offset(y: appeared ? 0 : 16)
                .opacity(appeared ? 1 : 0)
            }

            VStack {
                Spacer()
                HStack(spacing: 8) {
                    ForEach(0..<3, id: \.self) { index in
                        Circle()
                            .fill(gradient)
                            .frame(width: 9, height: 9)
                            .scaleEffect(pulsing ? 1 : 0.5)
                            .opacity(pulsing ? 1 : 0.35)
                            .animation(.easeInOut(duration: 0.5).repeatForever().delay(Double(index) * 0.16),
                                       value: pulsing)
                    }
                }
                .padding(.bottom, 72)
            }
        }
        .ignoresSafeArea()
        .onAppear {
            withAnimation(.spring(response: 0.7, dampingFraction: 0.65)) { appeared = true }
            pulsing = true
        }
    }

    private func glow(_ color: Color, x: CGFloat, y: CGFloat) -> some View {
        Circle()
            .fill(color.opacity(0.18))
            .frame(width: 300, height: 300)
            .blur(radius: 70)
            .offset(x: x, y: y)
    }
}
