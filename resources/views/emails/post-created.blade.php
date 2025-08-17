<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Post Baru - {{ config('app.name') }}</title>
</head>

<body style="margin: 0; padding: 0; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif; background-color: #f8fafc;">

    <table width="100%" cellpadding="0" cellspacing="0" style="background-color: #f8fafc; padding: 40px 0;">
        <tr>
            <td align="center">

                <!-- Email Container -->
                <table width="600" cellpadding="0" cellspacing="0" style="background-color: #ffffff; border-radius: 8px; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1); max-width: 600px; margin: 0 auto;">

                    <!-- Header -->
                    <tr>
                        <td style="padding: 40px 40px 30px 40px; border-bottom: 1px solid #e5e7eb;">
                            <h1 style="margin: 0; color: #111827; font-size: 24px; font-weight: 600; text-align: center;">
                                Post Baru Dipublikasikan
                            </h1>
                        </td>
                    </tr>

                    <!-- Content -->
                    <tr>
                        <td style="padding: 30px 40px;">

                            <!-- Greeting -->
                            <p style="margin: 0 0 20px 0; color: #374151; font-size: 16px; line-height: 1.6;">
                                Halo {{ $user->name }},
                            </p>

                            <p style="margin: 0 0 30px 0; color: #6b7280; font-size: 16px; line-height: 1.6;">
                                Kami senang berbagi post baru yang baru saja dipublikasikan di platform kami.
                            </p>

                            <!-- Post Card -->
                            <table width="100%" cellpadding="0" cellspacing="0" style="background-color: #f9fafb; border-radius: 8px; border: 1px solid #e5e7eb; margin-bottom: 30px;">
                                <tr>
                                    <td style="padding: 24px;">

                                        <!-- Cover Image -->
                                        @if($post->cover_image_url)
                                        <div style="text-align: center; margin-bottom: 20px;">
                                            <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($post->cover_image_url) }}"
                                                alt="{{ $post->cover_image_url }}"
                                                style="max-width: 100%; height: auto; border-radius: 6px; display: block; margin: 0 auto;">
                                        </div>
                                        @endif

                                        <!-- Category -->
                                        @if($post->category)
                                        <div style="margin-bottom: 16px;">
                                            <span style="background-color: #e5e7eb; color: #374151; padding: 4px 12px; border-radius: 12px; font-size: 12px; font-weight: 500; text-transform: uppercase;">
                                                {{ $post->category->name }}
                                            </span>
                                        </div>
                                        @endif

                                        <!-- Title -->
                                        <h2 style="margin: 0 0 16px 0; color: #111827; font-size: 20px; font-weight: 600; line-height: 1.4;">
                                            {{ $post->title }}
                                        </h2>

                                        <!-- Content Preview -->
                                        <p style="margin: 0 0 20px 0; color: #6b7280; font-size: 15px; line-height: 1.6;">
                                            {{ Str::limit(strip_tags($post->content), 250) }}
                                        </p>

                                        <!-- Meta Information -->
                                        <div style="font-size: 13px; color: #9ca3af; border-top: 1px solid #e5e7eb; padding-top: 16px;">
                                            <strong>Dipublikasikan:</strong> {{ $post->created_at->format('j F Y \p\u\k\u\l H:i') }}
                                        </div>

                                    </td>
                                </tr>
                            </table>

                            <!-- Footer Message -->
                            <p style="margin: 0 0 10px 0; color: #6b7280; font-size: 15px; line-height: 1.6;">
                                Terima kasih telah menjadi bagian dari komunitas kami!
                            </p>

                            <p style="margin: 0; color: #374151; font-size: 15px;">
                                Salam hangat,<br>
                                <strong>Tim {{ config('app.name') }}</strong>
                            </p>

                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td style="padding: 20px 40px; background-color: #f9fafb; border-top: 1px solid #e5e7eb; border-radius: 0 0 8px 8px;">
                            <p style="margin: 0; color: #9ca3af; font-size: 12px; line-height: 1.5; text-align: center;">
                                Jika Anda kesulitan mengklik tombol "Baca Post Lengkap", salin dan tempel URL berikut ke browser web Anda:<br>
                                <strong>{{ config('app.url') }}</strong>
                            </p>
                        </td>
                    </tr>

                </table>

            </td>
        </tr>
    </table>

</body>

</html>