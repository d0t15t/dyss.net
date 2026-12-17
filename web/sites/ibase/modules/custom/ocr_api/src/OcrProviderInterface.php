<?php

declare(strict_types=1);

namespace Drupal\ocr_api;

use Drupal\Component\Plugin\PluginInspectionInterface;

/**
 * Interface for OCR provider plugins.
 *
 * Each provider is responsible for running optical character recognition on an
 * image file and returning the resulting text. Providers may use local
 * binaries, remote APIs, or any other back-end.
 */
interface OcrProviderInterface extends PluginInspectionInterface {

  /**
   * Performs OCR on the image at the given path.
   *
   * @param string $imagePath
   *   Absolute filesystem path to the source image.
   *
   * @return string
   *   The recognized text. May be empty if nothing was detected.
   *
   * @throws \RuntimeException
   *   If the provider encounters an unrecoverable error.
   */
  public function recognize(string $imagePath): string;

  /**
   * Returns TRUE if this provider is usable in the current environment.
   *
   * For example, a Tesseract provider would return FALSE when the binary is
   * not installed.
   */
  public function isAvailable(): bool;

}
