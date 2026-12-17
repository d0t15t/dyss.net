<?php

declare(strict_types=1);

namespace Drupal\ocr_ai_automators\Plugin\AiAutomatorType;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\ai_automators\Attribute\AiAutomatorType;
use Drupal\ai_automators\PluginInterfaces\AiAutomatorTypeInterface;
use Drupal\ocr_ai_automators\PluginBaseClasses\ImageToText;

/**
 * OCR automator rule for text_long fields.
 *
 * Reads from a file or image field, runs OCR, and stores the result in a
 * text_long (formatted long text) field.
 */
#[AiAutomatorType(
  id: 'ocr:image_to_text_long',
  label: new TranslatableMarkup('OCR: Image / File to Text'),
  field_rule: 'text_long',
  target: '',
)]
final class OcrImageToTextLong extends ImageToText implements AiAutomatorTypeInterface {

  /**
   * {@inheritdoc}
   */
  public string $title = 'OCR: Image / File to Text';

}
