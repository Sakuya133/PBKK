using Avalonia;
using Avalonia.Headless;
using StudentManager;
using StudentManager.Tests;

[assembly: AvaloniaTestApplication(typeof(TestApp))]

namespace StudentManager.Tests;

public class TestApp
{
    // UseHeadlessDrawing = false agar render memakai Skia (hasil gambar nyata)
    public static AppBuilder BuildAvaloniaApp() => AppBuilder.Configure<App>()
        .WithInterFont()
        .UseSkia()
        .UseHeadless(new AvaloniaHeadlessPlatformOptions { UseHeadlessDrawing = false });
}
