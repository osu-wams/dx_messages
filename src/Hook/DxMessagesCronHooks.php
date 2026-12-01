<?php

declare(strict_types=1);

namespace Drupal\dx_messages\Hook;

use Drupal\Core\Datetime\DrupalDateTime;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Queue\QueueFactory;
use Drupal\datetime\Plugin\Field\FieldType\DateTimeItemInterface;
use Drupal\dx_messages\QueuedDXMessages;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Cron tasks for DX Messages.
 */
class DxMessagesCronHooks {

  public function __construct(
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly QueueFactory $queueFactory,
    #[Autowire(service: 'logger.channel.dx_messages')]
    private readonly LoggerInterface $logger,
  ) {}

  /**
   * Implements hook_cron().
   */
  #[Hook('cron')]
  public function cron(): void {
    $queue = $this->queueFactory->get('dx_messages');
    $currentDateTime = new DrupalDateTime('now', 'UTC');

    $moderation = $this->entityTypeManager
      ->getStorage('content_moderation_state')
      ->getQuery()
      ->accessCheck(FALSE)
      ->condition('workflow', 'message_publication')
      ->condition('moderation_state', 'published')
      ->execute();

    $moderation_ids = $this->entityTypeManager
      ->getStorage('content_moderation_state')
      ->loadMultiple($moderation);

    /** @var \Drupal\content_moderation\Entity\ContentModerationState $moderation_entity */
    $moderation_node_ids = [];

    foreach ($moderation_ids as $moderation_entity) {
      $moderation_node_ids[] = (int) $moderation_entity->content_entity_id->getString();
    }

    if (!empty($moderation_node_ids)) {
      $nodeStorage = $this->entityTypeManager->getStorage('node');
      $nids = $nodeStorage
        ->getQuery()
        ->accessCheck(FALSE)
        ->condition('type', 'messages')
        ->condition('status', 1)
        ->condition('nid', $moderation_node_ids, 'IN')
        ->condition('field_message_publish_day', $currentDateTime->format(DateTimeItemInterface::DATETIME_STORAGE_FORMAT), '<=')
        ->execute();

      $this->logger->info('Adding @count items to the queue.', ['@count' => \count($nids)]);

      /** @var \Drupal\node\Entity\Node[] $nodes */
      $nodes = $nodeStorage->loadMultiple($nids);

      foreach ($nodes as $node_to_check) {
        $message_id = $node_to_check->get('field_messages_response_id')
          ->getString();
        $queue->createItem(new QueuedDXMessages($message_id, $node_to_check->id()));
      }
    }
  }

}
