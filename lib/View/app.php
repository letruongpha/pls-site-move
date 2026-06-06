<?php
if ( ! defined( 'ABSPATH' ) ) {
	die( 'Kangaroos cannot jump here' );
}
?>
<div class="wrap pls-site-move-admin-wrap">
	<div id="pls-site-move-app">
		<style>
			.pls-site-move-initial-loader {
				display: flex;
				flex-direction: column;
				align-items: center;
				justify-content: center;
				gap: 20px;
				min-height: 350px;
			}
			.pls-site-move-logo-loader-container {
				position: relative;
				width: 80px;
				height: 80px;
				display: flex;
				align-items: center;
				justify-content: center;
			}
			.pls-site-move-logo-loader-ring {
				position: absolute;
				width: 100%;
				height: 100%;
				border: 3px solid #FAE6E9; /* --pls-site-move-primary-light */
				border-top: 3px solid #BA2025; /* --pls-site-move-primary */
				border-radius: 50%;
				animation: pls-site-move-spin-loader 1s linear infinite;
			}
			.pls-site-move-logo-loader-icon {
				width: 44px;
				height: 44px;
				display: flex;
				align-items: center;
				justify-content: center;
			}
			.pls-site-move-logo-loader-icon svg {
				width: 100%;
				height: 100%;
				display: block;
			}
			@keyframes pls-site-move-spin-loader {
				to { transform: rotate(360deg); }
			}
		</style>
		<div class="pls-site-move-initial-loader">
			<div class="pls-site-move-logo-loader-container">
				<div class="pls-site-move-logo-loader-ring"></div>
				<div class="pls-site-move-logo-loader-icon">
					<svg id="Layer_1" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 155.74 155.74">
						<defs>
							<style>
								.pls-loader-cls-1{fill:#ed2130;}
								.pls-loader-cls-1,.pls-loader-cls-2{fill-rule:evenodd;stroke-width:0px;}
								.pls-loader-cls-2{fill:#ba2025;}
							</style>
						</defs>
						<path class="pls-loader-cls-1" d="M115.03,117.59H36.28l-22.57-37.83,22.57-37.99h43.51l17.7,30.04h17.05l-17.86-30.04h18.18l22.24,37.51-4.87,8.44H44.07l9.25-15.91h26.3l-8.93-14.77h-25.65l-13.31,22.73,13.15,22.57h25.65l7.31-12.02h17.86l-7.14,12.03h35.23l-8.77,15.25Z"/>
						<path class="pls-loader-cls-2" d="M45.05,57.03l-8.75-15.24h43.49l-9.09,15.24h-25.65Z"/>
						<path class="pls-loader-cls-1" d="M13.87,79.76h17.91s13.26-22.73,13.26-22.73l-8.77-15.1-22.41,37.83Z"/>
						<path class="pls-loader-cls-2" d="M13.87,79.76h17.86l13.15,22.57-8.61,15.26-22.41-37.83Z"/>
						<path class="pls-loader-cls-2" d="M44.07,87.72l5.03-8.44h88l-4.87,8.44H44.07Z"/>
						<path class="pls-loader-cls-1" d="M96.7,41.74l18.16.02,17.7,30.04h-18.02l-17.84-30.06Z"/>
					</svg>
				</div>
			</div>
			<p style="color:#8e8e93;font-family:-apple-system,sans-serif;font-size:14px;margin:0">
				<?php esc_html_e( 'Loading PLS Site Move…', 'pls-site-move' ); ?>
			</p>
		</div>
	</div>
</div>
