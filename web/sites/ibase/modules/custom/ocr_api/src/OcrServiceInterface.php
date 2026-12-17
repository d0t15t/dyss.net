<?php

declare(strict_types=1);

namespace Drupal\ocr_api;

/**
 * Public API for the OCR service.
 *
 * The active provider is selected from ocr_api.settings and can be swapped at
 * runtime by changing config. Other modules should type-hint against this
 * interface rather than the concrete OcrService class.
 */
interface OcrServiceInterface {

  /**
   * Performs OCR on an image at an absolute filesystem path.
   *
   * @param string $absolutePath
   *   Absolute path to the image file.
   *
   * @return string
   *   Recognized text content.
   *
   * @throws \InvalidArgumentException
   *   If the file does not exist.
   * @throws \RuntimeException
   *   If the active provider fails.
   */
  public function recognizePath(string $absolutePath): string;

  /**
   * Performs OCR on an image referenced by a Drupal stream-wrapper URI.
   *
   * @param string $fileUri
   *   A Drupal file URI such as "public://photo.jpg".
   *
   * @return string
   *   Recognized text content.
   *
   * @throws \InvalidArgumentException
   *   If the URI cannot be resolved to an existing file.
   * @throws \RuntimeException
   *   If the active provider fails.
   */
  public function recognizeUri(string $fileUri): string;

  /**
   * Returns the active OCR provider plugin instance.
   */
  public function getProvider(): OcrProviderInterface;

  /**
   * Returns all discovered OCR provider plugin definitions, keyed by plugin ID.
   *
   * @return array[]
   */
  public function getProviderDefinitions(): array;

}
