<?php

declare(strict_types=1);

namespace Drupal\ocr_api;

use Drupal\Core\Plugin\PluginBase;

/**
 * Base class for OCR provider plugins.
 *
 * Concrete providers only need to implement ::recognize() and ::isAvailable().
 * Plugin configuration (binary path, language, API keys, etc.) is available
 * via $this->configuration.
 */
abstract class OcrProviderBase extends PluginBase implements OcrProviderInterface {

  /**
   * {@inheritdoc}
   */
  public function __construct(
    array $configuration,
    string $plugin_id,
    mixed $plugin_definition,
  ) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
    // Merge defaults after parent initializes $this->configuration so that
    // subclass overrides of defaultConfiguration() can safely reference any
    // state PluginBase sets up (plugin_id, plugin_definition, etc.).
    $this->configuration += $this->defaultConfiguration();
  }

  /**
   * Returns the default configuration for this provider.
   *
   * Override in subclasses to declare provider-specific defaults. This method
   * is called after PluginBase::__construct(), so $this->pluginId and
   * $this->pluginDefinition are available if needed.
   *
   * @return array<string, mixed>
   */
  protected function defaultConfiguration(): array {
    return [];
  }

}
