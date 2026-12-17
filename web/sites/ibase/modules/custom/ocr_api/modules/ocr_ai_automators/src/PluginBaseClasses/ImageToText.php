<?php

declare(strict_types=1);

namespace Drupal\ocr_ai_automators\PluginBaseClasses;

use Drupal\Core\Entity\ContentEntityInterface;
use Drupal\Core\Field\FieldDefinitionInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Logger\LoggerChannelTrait;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\Plugin\PluginBase;
use Drupal\ai_automators\PluginInterfaces\AiAutomatorTypeInterface;
use Drupal\ocr_api\OcrServiceInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Base class for OCR automator plugins that read from file/image fields.
 *
 * Concrete plugins need only declare the #[AiAutomatorType] attribute with
 * the appropriate field_rule for their output field type. All OCR logic lives
 * here so it is shared across field-type variants.
 *
 * Source (base) field types: file, image
 * Output: the plain text returned by the active OCR provider
 */
abstract class ImageToText extends PluginBase implements AiAutomatorTypeInterface, ContainerFactoryPluginInterface {

  use LoggerChannelTrait;

  public function __construct(
    array $configuration,
    string $plugin_id,
    mixed $plugin_definition,
    protected readonly OcrServiceInterface $ocrService,
  ) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition): static {
    return new static(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get(OcrServiceInterface::class),
    );
  }

  // ── AiAutomatorTypeInterface stubs ─────────────────────────────────────────

  /**
   * {@inheritdoc}
   */
  public function needsPrompt(): bool {
    return FALSE;
  }

  /**
   * {@inheritdoc}
   */
  public function advancedMode(): bool {
    return FALSE;
  }

  /**
   * {@inheritdoc}
   */
  public function helpText(): string {
    return 'Runs OCR on every file or image in the base field and writes the recognised text to the target field.';
  }

  /**
   * {@inheritdoc}
   *
   * Limits which field types are offered as the source (base) field.
   */
  public function allowedInputs(): array {
    return ['file', 'image'];
  }

  /**
   * {@inheritdoc}
   */
  public function placeholderText(): string {
    return '';
  }

  /**
   * {@inheritdoc}
   */
  public function tokens(ContentEntityInterface $entity): array {
    return [];
  }

  /**
   * {@inheritdoc}
   */
  public function extraFormFields(ContentEntityInterface $entity, FieldDefinitionInterface $fieldDefinition, FormStateInterface $formState, array $defaultValues = []): array {
    return [];
  }

  /**
   * {@inheritdoc}
   */
  public function extraAdvancedFormFields(ContentEntityInterface $entity, FieldDefinitionInterface $fieldDefinition, FormStateInterface $formState, array $defaultValues = []): array {
    return [];
  }

  /**
   * {@inheritdoc}
   */
  public function validateConfigValues($form, FormStateInterface $formState): void {}

  /**
   * {@inheritdoc}
   */
  public function checkIfEmpty(array $value, array $automatorConfig = []): array {
    return $value;
  }

  /**
   * {@inheritdoc}
   */
  public function ruleIsAllowed(ContentEntityInterface $entity, FieldDefinitionInterface $fieldDefinition): bool {
    return TRUE;
  }

  /**
   * {@inheritdoc}
   */
  public function generateTokens(ContentEntityInterface $entity, FieldDefinitionInterface $fieldDefinition, array $automatorConfig, $delta = 0): array {
    return [];
  }

  // ── Core logic ─────────────────────────────────────────────────────────────

  /**
   * {@inheritdoc}
   *
   * Iterates every item in the source field, runs OCR on each file, and
   * returns one text value per file. Files that produce empty output or cause
   * an error are skipped.
   */
  public function generate(ContentEntityInterface $entity, FieldDefinitionInterface $fieldDefinition, array $automatorConfig): array {
    $values = [];

    foreach ($entity->get($automatorConfig['base_field']) as $wrapper) {
      /** @var \Drupal\file\FileInterface|null $file */
      $file = $wrapper->entity;
      if (!$file) {
        continue;
      }

      try {
        $text = $this->ocrService->recognizeUri($file->getFileUri());
      }
      catch (\InvalidArgumentException | \RuntimeException $e) {
        $this->getLogger('ocr_api')->error(
          'OCR automator failed on @file: @msg',
          ['@file' => $file->getFilename(), '@msg' => $e->getMessage()],
        );
        continue;
      }

      if (trim($text) !== '') {
        $values[] = $text;
      }
    }

    return $values;
  }

  /**
   * {@inheritdoc}
   */
  public function verifyValue(ContentEntityInterface $entity, $value, FieldDefinitionInterface $fieldDefinition, array $automatorConfig): bool {
    return is_string($value) && trim($value) !== '';
  }

  /**
   * {@inheritdoc}
   */
  public function storeValues(ContentEntityInterface $entity, array $values, FieldDefinitionInterface $fieldDefinition, array $automatorConfig): bool {
    $entity->set($fieldDefinition->getName(), $values);
    return TRUE;
  }

}
