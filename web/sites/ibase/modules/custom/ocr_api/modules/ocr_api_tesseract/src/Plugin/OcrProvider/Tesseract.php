<?php

declare(strict_types=1);

namespace Drupal\ocr_api_tesseract\Plugin\OcrProvider;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\ocr_api\Attribute\OcrProvider;
use Drupal\ocr_api\OcrProviderBase;

/**
 * OCR provider that delegates to the Tesseract CLI.
 *
 * Configuration keys (passed via ocr_api.settings:provider_settings.tesseract):
 *   - binary:   Path to the tesseract executable (default: 'tesseract').
 *   - language: Tesseract language code(s), e.g. 'eng' or 'eng+fra'
 *               (default: 'eng').
 */
#[OcrProvider(
  id: 'tesseract',
  label: new TranslatableMarkup('Tesseract OCR'),
  description: new TranslatableMarkup('Uses the local Tesseract binary to perform OCR on images.'),
)]
final class Tesseract extends OcrProviderBase {

  /**
   * {@inheritdoc}
   */
  protected function defaultConfiguration(): array {
    return [
      'binary'   => 'tesseract',
      'language' => 'eng',
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function isAvailable(): bool {
    $binary = $this->configuration['binary'];
    $found  = shell_exec('which ' . escapeshellarg($binary) . ' 2>/dev/null');
    return !empty(trim((string) $found));
  }

  /**
   * {@inheritdoc}
   */
  public function recognize(string $imagePath): string {
    $ext = strtolower(pathinfo($imagePath, PATHINFO_EXTENSION));
    if ($ext === 'pdf') {
      return $this->recognizePdf($imagePath);
    }

    return $this->runTesseract($imagePath);
  }

  /**
   * Converts a PDF to a temporary PNG via pdftoppm, then runs Tesseract on it.
   */
  private function recognizePdf(string $pdfPath): string {
    $tempPrefix = sys_get_temp_dir() . '/ocr_pdf_' . uniqid();
    $cmd = ['pdftoppm', '-png', '-r', '300', '-singlefile', $pdfPath, $tempPrefix];

    $process = proc_open($cmd, [['pipe', 'r'], ['pipe', 'w'], ['pipe', 'w']], $pipes);
    if (!is_resource($process)) {
      throw new \RuntimeException('Failed to start pdftoppm for PDF conversion.');
    }

    fclose($pipes[0]);
    stream_get_contents($pipes[1]);
    $stderr = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $exitCode = proc_close($process);

    $pngPath = $tempPrefix . '.png';

    if ($exitCode !== 0 || !file_exists($pngPath)) {
      @unlink($pngPath);
      throw new \RuntimeException(
        sprintf('pdftoppm failed (code %d): %s', $exitCode, trim((string) $stderr))
      );
    }

    try {
      return $this->runTesseract($pngPath);
    }
    finally {
      @unlink($pngPath);
    }
  }

  /**
   * Runs the Tesseract binary on an image file and returns the recognised text.
   */
  private function runTesseract(string $imagePath): string {
    $binary   = $this->configuration['binary'];
    $language = $this->configuration['language'] ?: 'eng';

    $cmd = [$binary, $imagePath, 'stdout', '-l', $language];

    $process = proc_open($cmd, [['pipe', 'r'], ['pipe', 'w'], ['pipe', 'w']], $pipes);
    if (!is_resource($process)) {
      throw new \RuntimeException('Failed to start the Tesseract process.');
    }

    fclose($pipes[0]);
    $output   = stream_get_contents($pipes[1]);
    $stderr   = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $exitCode = proc_close($process);

    if ($exitCode !== 0) {
      throw new \RuntimeException(
        sprintf('Tesseract exited with code %d: %s', $exitCode, trim((string) $stderr))
      );
    }

    return (string) $output;
  }

}
