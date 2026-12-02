<?php

namespace Koen12344\ProductFrame\HookSubscribers;

use Koen12344\ProductFrame\EventManagement\SubscriberInterface;
use Koen12344\ProductFrame\Plugin;

class SaveFeedSubscriber implements SubscriberInterface {

	private $background_process;

	public function __construct($background_process) {

		$this->background_process = $background_process;
	}

	/**
	 * @inheritDoc
	 */
	public static function get_subscribed_hooks(): array {
		return [
			'save_post_prfr-feeds' => 'save_feed'
		];
	}


	public function save_feed($post_id){
		if (!isset($_POST['prfr_feed_metabox_nonce']) || !wp_verify_nonce(sanitize_key($_POST['prfr_feed_metabox_nonce']), 'prfr_save_feed_metabox') || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) ) {
			return;
		}

		if(!current_user_can('edit_post', $post_id)){
			return;
		}

		delete_post_meta($post_id, '_prfr_last_error');


		if(!empty($_REQUEST['_prfr_feed_url'])){
			$feed_url = sanitize_url(wp_unslash($_REQUEST['_prfr_feed_url']));

			$parsed_url = wp_parse_url($feed_url);
			if(!$parsed_url || !in_array($parsed_url['host'], Plugin::allowed_feed_hosts())){
				update_post_meta($post_id, '_prfr_last_error', __('Feed host URL not allowed', 'productframe'));
				return;
			}

			update_post_meta($post_id, '_prfr_feed_url', $feed_url);

			$this->background_process->push_to_queue([
				'action'    => 'download_feed',
				'feed_id'   => $post_id,
			]);

			$this->background_process->save()->dispatch();
		}

	}
}
