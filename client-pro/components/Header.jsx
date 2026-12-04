/**
 * Header Component
 *
 * Header navigation for the admin app.
 *
 * @package AnalogWP\CustomLibrary\Pro
 */

import { __ } from '@wordpress/i18n';

/**
 * Navigation items configuration.
 */
const navItems = [
	{
		hash: '#dashboard',
		label: __( 'Dashboard', 'analogwp-library' ),
	},
	{
		hash: '#connections',
		label: __( 'Connections', 'analogwp-library' ),
		showIf: () => {
			const mode = window.agwpProAdmin?.mode || 'standalone';
			return mode !== 'standalone';
		},
	},
	{
		hash: '#reports',
		label: __( 'Reports', 'analogwp-library' ),
		showIf: () => {
			const mode = window.agwpProAdmin?.mode || 'standalone';
			return mode !== 'client';
		},
	},
];

/**
 * Header component for the admin app.
 *
 * @param {Object} props               Component props.
 * @param {string} props.currentRoute  Current active route hash.
 * @return {JSX.Element} Header component.
 */
const Header = ( { currentRoute } ) => {
	/**
	 * Check if a nav item is active.
	 *
	 * @param {string} hash The hash to check.
	 * @return {boolean} Whether the item is active.
	 */
	const isActive = ( hash ) => {
		if ( ( ! currentRoute || currentRoute === '' ) && hash === '#dashboard' ) {
			return true;
		}
		return currentRoute === hash;
	};

	return (
		<header className="agwp-pro-header">
			<div className="agwp-pro-header__container">
				<div className="agwp-pro-header__logo">
					<span className="agwp-pro-header__title">
						{ ( window.agwpProAdmin?.pluginPublicName || __( 'Custom Library', 'analogwp-library' ) ) }
					</span>
				</div>
				<nav className="agwp-pro-header__nav">
					{ navItems
						.filter( ( item ) => ! item.showIf || item.showIf() )
						.map( ( item ) => (
							<a
								key={ item.hash }
								href={ item.hash }
								className={ `agwp-pro-header__link ${
									isActive( item.hash ) ? 'is-active' : ''
								}` }
							>
								{ item.label }
							</a>
						) )
					}
				</nav>
			</div>
		</header>
	);
};

export default Header;
