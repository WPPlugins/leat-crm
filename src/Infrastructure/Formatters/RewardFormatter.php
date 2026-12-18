<?php
/**
 * Reward formatter
 *
 * @package Leat\Infrastructure\Formatters
 */

namespace Leat\Infrastructure\Formatters;

use Leat\Domain\Interfaces\LeatRewardRepositoryInterface;

/**
 * Class RewardFormatter
 *
 * Formats reward data from API responses.
 *
 * Only keys the plugin relies on are listed.
 * The live API sends `is_active` on raw rewards, NOT `active`; the formatter
 * reads `is_active` first and keeps `active` only as a defensive fallback
 * that live responses never populate.
 *
 * @package Leat\Infrastructure\Formatters
 *
 * @phpstan-type LeatRewardRaw array{
 *   uuid: string,
 *   title?: string,
 *   required_credits?: int|null,
 *   reward_type?: string|null,
 *   is_active?: bool,
 *   active?: bool,
 *   attributes?: array<string, mixed>,
 *   media?: array{type?: string|null, value?: string|null}|null
 * }
 * @phpstan-import-type LeatReward from LeatRewardRepositoryInterface
 */
class RewardFormatter {

	/**
	 * Format a reward from the API response.
	 *
	 * @param  array $reward The raw reward data from the API.
	 * @return LeatReward The formatted reward data.
	 *
	 * @phpstan-param LeatRewardRaw $reward
	 */
	public function format( array $reward ): array {
		$media_data = $reward['media'] ?? null;
		$media      = $media_data ? array(
			'type'  => $media_data['type'] ?? null,
			'value' => $media_data['value'] ?? null,
		) : null;

		return array(
			'uuid'             => $reward['uuid'],
			'title'            => $reward['title'] ?? '',
			'required_credits' => $reward['required_credits'] ?? null,
			'type'             => $reward['reward_type'] ?? null,
			// The live API sends `is_active`; `active` is kept as a fallback.
			'active'           => (bool) ( $reward['is_active'] ?? $reward['active'] ?? true ),
			'attributes'       => $reward['attributes'] ?? array(),
			'media'            => $media,
		);
	}
}
