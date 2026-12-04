/**
 * Dashboard Page Component
 *
 * @package AnalogWP\CustomLibrary\Pro
 */

import { __ } from '@wordpress/i18n';

/**
 * Get the current mode from global config.
 *
 * @return {string} Current mode.
 */
const getMode = () => window.agwpProAdmin?.mode || 'standalone';

/**
 * Dashboard cards configuration.
 */
const dashboardCards = [
	{
		hash: '#reports',
		title: __( 'Import Reports', 'analogwp-library' ),
		description: __( 'View template import analytics and statistics.', 'analogwp-library' ),
		icon: (
			<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
				<path d="M3 3V21H21" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round"/>
				<path d="M7 14L11 10L15 14L21 8" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round"/>
			</svg>
		),
		showIf: () => getMode() !== 'client',
	},
	{
		hash: '#connections',
		title: __( 'Connections', 'analogwp-library' ),
		description: __( 'Manage your server and client connections.', 'analogwp-library' ),
		icon: (
			<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
				<path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round"/>
				<path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round"/>
			</svg>
		),
		showIf: () => getMode() !== 'standalone',
	},
];

/**
 * Dashboard page component.
 *
 * @return {JSX.Element} Dashboard component.
 */
const Dashboard = () => {
	const visibleCards = dashboardCards.filter( ( card ) => ! card.showIf || card.showIf() );

	return (
		<div className="agwp-pro-page agwp-pro-dashboard">
			<div className="agwp-pro-page__header">
				<h1>{ __( 'Dashboard', 'analogwp-library' ) }</h1>
				<p className="agwp-pro-page__description">
					{ __( 'Welcome to ' + ( window.agwpProAdmin?.pluginPublicName || __( 'Custom Library', 'analogwp-library' ) ) + '. Manage your connections and view template analytics.', 'analogwp-library' ) }
				</p>
			</div>

			{ visibleCards.length > 0 && (
				<div className="agwp-pro-dashboard__cards">
					{ visibleCards.map( ( card ) => (
						<a key={ card.hash } href={ card.hash } className="agwp-pro-dashboard__card">
							<div className="agwp-pro-dashboard__card-icon">
								{ card.icon }
							</div>
							<h3>{ card.title }</h3>
							<p>{ card.description }</p>
						</a>
					) ) }
				</div>
			) }
		</div>
	);
};

export default Dashboard;
