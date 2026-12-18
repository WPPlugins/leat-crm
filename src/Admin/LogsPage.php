<?php
/**
 * Logs viewer page for the Leat plugin.
 *
 * @package Leat\Admin
 */

namespace Leat\Admin;

use Leat\Logger;

/**
 * Handles the logs viewer admin page.
 */
class LogsPage {

	/**
	 * Initialize hooks.
	 *
	 * @return void
	 */
	public function init(): void {
		add_action( 'admin_menu', array( $this, 'add_logs_submenu_page' ) );
		add_action( 'admin_post_leat_clear_logs', array( $this, 'handle_clear_logs' ) );
	}

	/**
	 * Add logs submenu page under Leat menu.
	 *
	 * @return void
	 */
	public function add_logs_submenu_page(): void {
		add_submenu_page(
			'leat',
			__( 'Logs', 'leat-crm' ),
			__( 'Logs', 'leat-crm' ),
			'manage_options',
			'leat-logs',
			array( $this, 'render_logs_page' )
		);
	}

	/**
	 * Handle clear logs action.
	 *
	 * @return void
	 */
	public function handle_clear_logs(): void {
		// Check for admin capabilities.
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Unauthorized', 'leat-crm' ) );
		}

		// Verify nonce.
		check_admin_referer( 'leat_clear_logs' );

		Logger::clear_logs();

		// Redirect back to logs page.
		wp_safe_redirect( admin_url( 'admin.php?page=leat-logs&cleared=1' ) );
		exit;
	}

	/**
	 * Render the logs page.
	 *
	 * @return void
	 */
	public function render_logs_page(): void {
		$logs = Logger::get_logs();

		// Handle filter by level.
		$filter_level = isset( $_GET['level'] ) ? sanitize_text_field( wp_unslash( $_GET['level'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( $filter_level ) {
			$logs = array_filter(
				$logs,
				function ( $log ) use ( $filter_level ) {
					return $log['level'] === $filter_level;
				}
			);
		}

		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Leat Logs', 'leat-crm' ); ?></h1>

			<?php if ( isset( $_GET['cleared'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
				<div class="notice notice-success is-dismissible">
					<p><?php esc_html_e( 'Logs cleared successfully.', 'leat-crm' ); ?></p>
				</div>
			<?php endif; ?>

			<?php if ( Logger::is_daily_cap_reached() ) : ?>
				<div class="notice notice-warning">
					<p><?php esc_html_e( "Today's log file has reached its size limit, so Leat now skips info and debug entries until tomorrow. Warnings and errors are still logged.", 'leat-crm' ); ?></p>
				</div>
			<?php endif; ?>

			<div class="tablenav top">
				<div class="alignleft actions">
					<form method="get" action="">
						<input type="hidden" name="page" value="leat-logs">
						<select name="level" id="filter-by-level">
							<option value=""><?php esc_html_e( 'All Levels', 'leat-crm' ); ?></option>
							<option value="DEBUG" <?php selected( $filter_level, 'DEBUG' ); ?>><?php esc_html_e( 'Debug', 'leat-crm' ); ?></option>
							<option value="INFO" <?php selected( $filter_level, 'INFO' ); ?>><?php esc_html_e( 'Info', 'leat-crm' ); ?></option>
							<option value="WARNING" <?php selected( $filter_level, 'WARNING' ); ?>><?php esc_html_e( 'Warning', 'leat-crm' ); ?></option>
							<option value="ERROR" <?php selected( $filter_level, 'ERROR' ); ?>><?php esc_html_e( 'Error', 'leat-crm' ); ?></option>
						</select>
						<input type="submit" class="button" value="<?php esc_attr_e( 'Filter', 'leat-crm' ); ?>">
					</form>
				</div>
				<div class="alignright actions">
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="leat_clear_logs">
						<?php wp_nonce_field( 'leat_clear_logs' ); ?>
						<input type="submit" class="button button-secondary" value="<?php esc_attr_e( 'Clear All Logs', 'leat-crm' ); ?>" onclick="return confirm('<?php esc_attr_e( 'Are you sure you want to clear all logs?', 'leat-crm' ); ?>');">
					</form>
				</div>
			</div>

			<p class="description">
				<?php
				printf(
					/* translators: %d: number of log entries */
					esc_html__( 'Showing %d log entries (last 1000 entries are kept).', 'leat-crm' ),
					esc_html( count( $logs ) )
				);
				?>
			</p>

			<?php if ( empty( $logs ) ) : ?>
				<p><?php esc_html_e( 'No logs found.', 'leat-crm' ); ?></p>
			<?php else : ?>
				<table class="wp-list-table widefat fixed striped">
					<thead>
						<tr>
							<th style="width: 160px;"><?php esc_html_e( 'Timestamp', 'leat-crm' ); ?></th>
							<th style="width: 80px;"><?php esc_html_e( 'Level', 'leat-crm' ); ?></th>
							<th><?php esc_html_e( 'Message', 'leat-crm' ); ?></th>
							<th style="width: 30%;"><?php esc_html_e( 'Context', 'leat-crm' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $logs as $log ) : ?>
							<?php
							$level_class = '';
							switch ( $log['level'] ) {
								case 'ERROR':
									$level_class = 'error';
									break;
								case 'WARNING':
									$level_class = 'warning';
									break;
								case 'INFO':
									$level_class = 'info';
									break;
								case 'DEBUG':
									$level_class = 'debug';
									break;
							}
							?>
							<tr>
								<td><?php echo esc_html( $log['timestamp'] ); ?></td>
								<td>
									<span class="log-level log-level-<?php echo esc_attr( strtolower( $log['level'] ) ); ?>">
										<?php echo esc_html( $log['level'] ); ?>
									</span>
								</td>
								<td><?php echo esc_html( $log['message'] ); ?></td>
								<td>
									<?php
									$has_context = ! empty( $log['context'] );
									$has_extra   = ! empty( $log['extra'] );
									?>
									<?php if ( $has_context || $has_extra ) : ?>
										<details>
											<summary style="cursor: pointer;">
												<?php
												if ( $has_context && $has_extra ) {
													esc_html_e( 'View Context & Extra', 'leat-crm' );
												} elseif ( $has_context ) {
													esc_html_e( 'View Context', 'leat-crm' );
												} else {
													esc_html_e( 'View Extra', 'leat-crm' );
												}
												?>
											</summary>
											<?php if ( $has_context ) : ?>
												<strong style="display: block; margin-top: 10px;"><?php esc_html_e( 'Context:', 'leat-crm' ); ?></strong>
												<pre style="margin-top: 5px; background: #f5f5f5; padding: 10px; border-radius: 3px; overflow-x: auto; font-size: 12px;"><?php echo esc_html( wp_json_encode( $log['context'], JSON_PRETTY_PRINT ) ); ?></pre>
											<?php endif; ?>
											<?php if ( $has_extra ) : ?>
												<strong style="display: block; margin-top: 10px;"><?php esc_html_e( 'Extra:', 'leat-crm' ); ?></strong>
												<pre style="margin-top: 5px; background: #f5f5f5; padding: 10px; border-radius: 3px; overflow-x: auto; font-size: 12px;"><?php echo esc_html( wp_json_encode( $log['extra'], JSON_PRETTY_PRINT ) ); ?></pre>
											<?php endif; ?>
										</details>
									<?php else : ?>
										<em><?php esc_html_e( 'No context', 'leat-crm' ); ?></em>
									<?php endif; ?>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</div>

		<style>
			.log-level {
				display: inline-block;
				padding: 3px 8px;
				border-radius: 3px;
				font-size: 11px;
				font-weight: 600;
				text-transform: uppercase;
			}
			.log-level-error {
				background: #dc3232;
				color: white;
			}
			.log-level-warning {
				background: #ffb900;
				color: #000;
			}
			.log-level-info {
				background: #00a0d2;
				color: white;
			}
			.log-level-debug {
				background: #f0f0f0;
				color: #666;
			}
			.tablenav.top {
				display: flex;
				justify-content: space-between;
				margin-bottom: 15px;
			}
		</style>
		<?php
	}
}
