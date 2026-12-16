<?php

namespace App\Http\Requests\Admin\Concerns;

trait FormatsUploadErrors
{
    /**
     * Format descriptive Indonesian error message when PHP rejects a file upload before Laravel validation.
     */
    protected function uploadFailureMessage(string $field, string $label, string $maxLabel): string
    {
        $errorCode = $this->file($field)?->getError();

        if ($errorCode === null && isset($_FILES[$field]['error'])) {
            $errorCode = (int) $_FILES[$field]['error'];
        }

        return match ($errorCode) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => "{$label} gagal diunggah karena melebihi batas ukuran server PHP (pastikan {$maxLabel} dan post_max_size mencukupi).",
            UPLOAD_ERR_NO_TMP_DIR => "{$label} gagal diunggah karena folder temporary upload PHP tidak ditemukan (upload_tmp_dir / TMP).",
            UPLOAD_ERR_CANT_WRITE => "{$label} gagal disimpan ke folder temporary server PHP (upload_tmp_dir tidak memiliki izin tulis).",
            UPLOAD_ERR_PARTIAL => "{$label} hanya terunggah sebagian. Silakan coba unggah ulang.",
            default => "{$label} gagal diunggah ke server PHP. Pastikan ukuran {$maxLabel} dan konfigurasi server mencukupi.",
        };
    }
}
