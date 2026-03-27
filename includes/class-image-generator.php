<?php
defined('ABSPATH') || exit;

/**
 * ZonAuto_Image_Generator v3.3.1
 *
 * Fitur poster/frame dinonaktifkan per permintaan.
 * Featured image sekarang diambil langsung dari URL sumber di class-wp-publisher.php.
 * Class ini dipertahankan agar tidak ada error jika masih dipanggil dari scheduler,
 * tapi selalu mengembalikan null sehingga wp-publisher akan fallback ke foto asli.
 */
class ZonAuto_Image_Generator {

    /**
     * Selalu return null — wp-publisher akan menggunakan foto asli dari URL sumber.
     */
    public static function create(string $headline, string $source_name, ?string $photo_url = null): ?string {
        // Poster/frame generation dinonaktifkan.
        // Featured image diambil langsung dari URL sumber oleh ZonAuto_WP_Publisher.
        return null;
    }
}
