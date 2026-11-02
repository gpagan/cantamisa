<?php

declare(strict_types=1);

namespace CantaMisa\Support;

use CantaMisa\Core\Exceptions\ValidacionException;
use CantaMisa\Repositories\ArchivoRepository;

/**
 * Sube y guarda una imagen validando el MIME real (finfo), la re-codifica
 * con GD a WebP (esto de paso quita EXIF y cualquier payload oculto) y la
 * deja en storage/, fuera del docroot — servida luego por /media/{ulid}
 * (§2 y §10 de CLAUDE.md).
 */
final class SubidaArchivo
{
    private const MIME_PERMITIDOS = ['image/jpeg', 'image/png', 'image/webp'];
    private const TAMANO_MAXIMO = 5 * 1024 * 1024;
    private const ANCHO_MAXIMO = 800;
    private const TAMANO_MAXIMO_PDF = 15 * 1024 * 1024;
    private const TAMANO_MAXIMO_DOCUMENTO = 25 * 1024 * 1024;

    /**
     * Mime real (finfo) => extensión de archivo. Cubre PDF y los formatos de
     * Office modernos (.docx/.xlsx/.pptx) y legacy (.doc/.xls/.ppt) para la
     * sección "Documentos de la Iglesia" (§6.9 de CLAUDE.md).
     */
    private const MIME_DOCUMENTOS = [
        'application/pdf' => 'pdf',
        'application/msword' => 'doc',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
        'application/vnd.ms-excel' => 'xls',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
        'application/vnd.ms-powerpoint' => 'ppt',
        'application/vnd.openxmlformats-officedocument.presentationml.presentation' => 'pptx',
    ];

    public function __construct(
        private readonly ArchivoRepository $archivos,
        private readonly string $directorioStorage,
    ) {
    }

    /**
     * @param array<string, mixed> $archivoSubido una entrada de $_FILES
     */
    public function guardarImagen(array $archivoSubido, string $categoria, ?int $subidoPor = null): string
    {
        $error = $archivoSubido['error'] ?? UPLOAD_ERR_NO_FILE;

        if ($error !== UPLOAD_ERR_OK) {
            throw new ValidacionException(['foto' => ['No se pudo subir la imagen.']]);
        }

        if ((int) $archivoSubido['size'] > self::TAMANO_MAXIMO) {
            throw new ValidacionException(['foto' => ['La imagen no puede pesar más de 5 MB.']]);
        }

        $rutaTemporal = (string) $archivoSubido['tmp_name'];
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mimeReal = $finfo->file($rutaTemporal);

        if (!in_array($mimeReal, self::MIME_PERMITIDOS, true)) {
            throw new ValidacionException(['foto' => ['La imagen debe ser JPG, PNG o WEBP.']]);
        }

        $imagen = match ($mimeReal) {
            'image/jpeg' => @imagecreatefromjpeg($rutaTemporal),
            'image/png' => @imagecreatefrompng($rutaTemporal),
            'image/webp' => @imagecreatefromwebp($rutaTemporal),
            default => false,
        };

        if ($imagen === false) {
            throw new ValidacionException(['foto' => ['No se pudo procesar la imagen.']]);
        }

        if (imagesx($imagen) > self::ANCHO_MAXIMO) {
            $redimensionada = imagescale($imagen, self::ANCHO_MAXIMO);

            if ($redimensionada !== false) {
                $imagen = $redimensionada;
            }
        }

        $ulid = Ulid::generar();
        $rutaRelativa = $categoria . '/' . $ulid . '.webp';
        $rutaAbsoluta = $this->directorioStorage . '/' . $rutaRelativa;

        if (!is_dir(dirname($rutaAbsoluta))) {
            mkdir(dirname($rutaAbsoluta), 0775, true);
        }

        imagepalettetotruecolor($imagen);
        imagealphablending($imagen, true);
        imagesavealpha($imagen, true);
        imagewebp($imagen, $rutaAbsoluta, 82);
        imagedestroy($imagen);

        $this->archivos->crear([
            'ulid' => $ulid,
            'ruta' => $rutaRelativa,
            'mime' => 'image/webp',
            'bytes' => (int) filesize($rutaAbsoluta),
            'sha256' => (string) hash_file('sha256', $rutaAbsoluta),
            'subido_por' => $subidoPor,
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        return $ulid;
    }

    /**
     * Variante para procesos de consola (importadores) que ya tienen el
     * archivo en disco y no pasan por $_FILES: reutiliza exactamente la misma
     * validación y recodificación que una subida normal.
     */
    public function guardarImagenDesdeRuta(string $ruta, string $categoria, ?int $subidoPor = null): string
    {
        if (!is_file($ruta)) {
            throw new ValidacionException(['foto' => ['El archivo de imagen no existe.']]);
        }

        return $this->guardarImagen([
            'name' => basename($ruta),
            'tmp_name' => $ruta,
            'error' => UPLOAD_ERR_OK,
            'size' => (int) filesize($ruta),
        ], $categoria, $subidoPor);
    }

    /**
     * La partitura en PDF: a diferencia de guardarImagen(), no hay nada que
     * recodificar (un PDF no se "re-renderiza" con GD) — se valida el MIME
     * real y se copia tal cual a storage/.
     *
     * @param array<string, mixed> $archivoSubido una entrada de $_FILES
     */
    public function guardarPdf(array $archivoSubido, string $categoria, ?int $subidoPor = null): string
    {
        $error = $archivoSubido['error'] ?? UPLOAD_ERR_NO_FILE;

        if ($error !== UPLOAD_ERR_OK) {
            throw new ValidacionException(['partitura' => ['No se pudo subir el archivo.']]);
        }

        if ((int) $archivoSubido['size'] > self::TAMANO_MAXIMO_PDF) {
            throw new ValidacionException(['partitura' => ['El PDF no puede pesar más de 15 MB.']]);
        }

        $rutaTemporal = (string) $archivoSubido['tmp_name'];
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mimeReal = $finfo->file($rutaTemporal);

        if ($mimeReal !== 'application/pdf') {
            throw new ValidacionException(['partitura' => ['El archivo debe ser un PDF.']]);
        }

        $ulid = Ulid::generar();
        $rutaRelativa = $categoria . '/' . $ulid . '.pdf';
        $rutaAbsoluta = $this->directorioStorage . '/' . $rutaRelativa;

        if (!is_dir(dirname($rutaAbsoluta))) {
            mkdir(dirname($rutaAbsoluta), 0775, true);
        }

        if (!move_uploaded_file($rutaTemporal, $rutaAbsoluta)) {
            throw new ValidacionException(['partitura' => ['No se pudo guardar el archivo.']]);
        }

        $this->archivos->crear([
            'ulid' => $ulid,
            'ruta' => $rutaRelativa,
            'mime' => 'application/pdf',
            'bytes' => (int) filesize($rutaAbsoluta),
            'sha256' => (string) hash_file('sha256', $rutaAbsoluta),
            'subido_por' => $subidoPor,
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        return $ulid;
    }

    /**
     * Variante de guardarPdf() para consola: el origen es un archivo que ya
     * está en disco, así que se copia en vez de mover una subida temporal.
     */
    public function guardarPdfDesdeRuta(string $ruta, string $categoria, ?int $subidoPor = null): string
    {
        if (!is_file($ruta)) {
            throw new ValidacionException(['partitura' => ['El archivo PDF no existe.']]);
        }

        if ((int) filesize($ruta) > self::TAMANO_MAXIMO_PDF) {
            throw new ValidacionException(['partitura' => ['El PDF no puede pesar más de 15 MB.']]);
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);

        if ($finfo->file($ruta) !== 'application/pdf') {
            throw new ValidacionException(['partitura' => ['El archivo debe ser un PDF.']]);
        }

        $ulid = Ulid::generar();
        $rutaRelativa = $categoria . '/' . $ulid . '.pdf';
        $rutaAbsoluta = $this->directorioStorage . '/' . $rutaRelativa;

        if (!is_dir(dirname($rutaAbsoluta))) {
            mkdir(dirname($rutaAbsoluta), 0775, true);
        }

        if (!copy($ruta, $rutaAbsoluta)) {
            throw new ValidacionException(['partitura' => ['No se pudo copiar el archivo.']]);
        }

        $this->archivos->crear([
            'ulid' => $ulid,
            'ruta' => $rutaRelativa,
            'mime' => 'application/pdf',
            'bytes' => (int) filesize($rutaAbsoluta),
            'sha256' => (string) hash_file('sha256', $rutaAbsoluta),
            'subido_por' => $subidoPor,
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        return $ulid;
    }

    /**
     * PDF/Word/Excel/PowerPoint para "Documentos de la Iglesia": igual que
     * guardarPdf(), se valida el MIME real contra una lista blanca y se
     * copia tal cual (un .docx no se "re-renderiza" con GD).
     *
     * @param array<string, mixed> $archivoSubido una entrada de $_FILES
     */
    public function guardarDocumento(array $archivoSubido, string $categoria, ?int $subidoPor = null): string
    {
        $error = $archivoSubido['error'] ?? UPLOAD_ERR_NO_FILE;

        if ($error !== UPLOAD_ERR_OK) {
            throw new ValidacionException(['archivo' => ['No se pudo subir el archivo.']]);
        }

        if ((int) $archivoSubido['size'] > self::TAMANO_MAXIMO_DOCUMENTO) {
            throw new ValidacionException(['archivo' => ['El archivo no puede pesar más de 25 MB.']]);
        }

        $rutaTemporal = (string) $archivoSubido['tmp_name'];
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mimeReal = $finfo->file($rutaTemporal);
        $extension = self::MIME_DOCUMENTOS[$mimeReal] ?? null;

        if ($extension === null) {
            throw new ValidacionException(['archivo' => ['El archivo debe ser PDF, Word, Excel o PowerPoint.']]);
        }

        $ulid = Ulid::generar();
        $rutaRelativa = $categoria . '/' . $ulid . '.' . $extension;
        $rutaAbsoluta = $this->directorioStorage . '/' . $rutaRelativa;

        if (!is_dir(dirname($rutaAbsoluta))) {
            mkdir(dirname($rutaAbsoluta), 0775, true);
        }

        if (!move_uploaded_file($rutaTemporal, $rutaAbsoluta)) {
            throw new ValidacionException(['archivo' => ['No se pudo guardar el archivo.']]);
        }

        $this->archivos->crear([
            'ulid' => $ulid,
            'ruta' => $rutaRelativa,
            'mime' => $mimeReal,
            'bytes' => (int) filesize($rutaAbsoluta),
            'sha256' => (string) hash_file('sha256', $rutaAbsoluta),
            'subido_por' => $subidoPor,
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        return $ulid;
    }

    public function eliminar(string $ulid): void
    {
        $archivo = $this->archivos->buscarPorUlid($ulid);

        if ($archivo === null) {
            return;
        }

        $rutaAbsoluta = $this->directorioStorage . '/' . $archivo['ruta'];

        if (is_file($rutaAbsoluta)) {
            unlink($rutaAbsoluta);
        }

        $this->archivos->eliminarPorUlid($ulid);
    }
}
