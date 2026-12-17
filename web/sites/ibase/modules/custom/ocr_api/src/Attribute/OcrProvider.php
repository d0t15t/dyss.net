<?php

declare(strict_types=1);

namespace Drupal\ocr_api\Attribute;

use Drupal\Component\Plugin\Attribute\Plugin;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Defines the OcrProvider plugin attribute.
 *
 * Plugin namespace: Plugin\OcrProvider
 *
 * @see \Drupal\ocr_api\OcrProviderInterface
 * @see \Drupal\ocr_api\OcrProviderBase
 * @see \Drupal\ocr_api\OcrProviderManager
 * @see plugin_api
 */
#[\Attribute(\Attribute::TARGET_CLASS)]
final class OcrProvider extends Plugin {

  /**
   * @param string $id
   *   Unique plugin ID.
   * @param \Drupal\Core\StringTranslation\TranslatableMarkup|string $label
   *   Human-readable provider name.
   * @param \Drupal\Core\StringTranslation\TranslatableMarkup|string $description
   *   Short description shown in provider selection UIs.
   * @param class-string|null $deriver
   *   Optional deriver class.
   */
  public function __construct(
    public readonly string $id,
    public readonly TranslatableMarkup|string $label,
    public readonly TranslatableMarkup|string $description = '',
    public readonly ?string $deriver = NULL,
  ) {}

}
