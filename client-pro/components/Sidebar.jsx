/**
 * Sidebar Component
 *
 * Navigation sidebar with hash-based links.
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
		icon: '🏠',
	},
	{
		hash: '#connections',
		label: __( 'Connections', 'analogwp-library' ),
		icon: '🔗',
		showIf: () => {
			const mode = window.agwpProAdmin?.mode || 'standalone';
			return mode !== 'standalone';
		},
	},
	{
		hash: '#reports',
		label: __( 'Reports', 'analogwp-library' ),
		icon: '📊',
		showIf: () => {
			const mode = window.agwpProAdmin?.mode || 'standalone';
			return mode !== 'client';
		},
	},
];

/**
 * Sidebar component.
 *
 * @param {Object} props               Component props.
 * @param {string} props.currentRoute  Current active route hash.
 * @return {JSX.Element} Sidebar component.
 */
const Sidebar = ( { currentRoute } ) => {
	/**
	 * Check if a nav item is active.
	 *
	 * @param {string} hash The hash to check.
	 * @return {boolean} Whether the item is active.
	 */
	const isActive = ( hash ) => {
		// Handle empty hash (default to dashboard).
		if ( ( ! currentRoute || currentRoute === '' ) && hash === '#dashboard' ) {
			return true;
		}
		return currentRoute === hash;
	};

	return (
		<aside className="agwp-pro-sidebar">
			<nav className="agwp-pro-sidebar__nav">
				<ul>
					{ navItems
						.filter( ( item ) => ! item.showIf || item.showIf() )
						.map( ( item ) => (
							<li key={ item.hash }>
								<a
									href={ item.hash }
									className={ `agwp-pro-sidebar__link ${
										isActive( item.hash ) ? 'is-active' : ''
									}` }
								>
									<span className="agwp-pro-sidebar__icon">{ item.icon }</span>
									<span>{ item.label }</span>
								</a>
							</li>
						) )
					}
				</ul>
			</nav>
		</aside>
	);
};

export default Sidebar;
