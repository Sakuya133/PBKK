using Avalonia;
using Avalonia.Headless;
using InventarisLab;
using ScreenshotRunner;

[assembly: AvaloniaTestApplication(typeof(TestApp))]

namespace ScreenshotRunner;

public class TestApp
{
    // UseHeadlessDrawing = false agar render memakai Skia (hasil gambar nyata)
    public static AppBuilder BuildAvaloniaApp() => AppBuilder.Configure<App>()
        .WithInterFont()
        .UseSkia()
        .UseHeadless(new AvaloniaHeadlessPlatformOptions { UseHeadlessDrawing = false });
}
