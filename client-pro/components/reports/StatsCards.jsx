/**
 * Stats Cards Component
 *
 * Displays summary statistics cards.
 *
 * @package AnalogWP\CustomLibrary\Pro
 */

import { __ } from '@wordpress/i18n';

/**
 * Stats Cards component.
 *
 * @param {Object} props       Component props.
 * @param {Object} props.stats Stats data object.
 * @return {JSX.Element} StatsCards component.
 */
const StatsCards = ( { stats } ) => {
	if ( ! stats ) {
		return null;
	}

	const cards = [
		{
			label: __( 'Total Imports', 'analogwp-library' ),
			value: stats.total || 0,
			icon: (<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icons-tabler-outline icon-tabler-chart-arrows-vertical"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M18 21v-14" /><path d="M9 15l3 -3l3 3" /><path d="M15 10l3 -3l3 3" /><path d="M3 21l18 0" /><path d="M12 21l0 -9" /><path d="M3 6l3 -3l3 3" /><path d="M6 21v-18" /></svg>),
			color: '#fff',
		},
		{
			label: __( 'Local Imports', 'analogwp-library' ),
			value: stats.local || 0,
			icon: (<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icons-tabler-outline icon-tabler-device-floppy"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M6 4h10l4 4v10a2 2 0 0 1 -2 2h-12a2 2 0 0 1 -2 -2v-12a2 2 0 0 1 2 -2" /><path d="M10 14a2 2 0 1 0 4 0a2 2 0 1 0 -4 0" /><path d="M14 4l0 4l-6 0l0 -4" /></svg>),
			color: '#fff',
		},
		{
			label: __( 'Remote Imports', 'analogwp-library' ),
			value: stats.remote || 0,
			icon: (<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icons-tabler-outline icon-tabler-world"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M3 12a9 9 0 1 0 18 0a9 9 0 0 0 -18 0" /><path d="M3.6 9h16.8" /><path d="M3.6 15h16.8" /><path d="M11.5 3a17 17 0 0 0 0 18" /><path d="M12.5 3a17 17 0 0 1 0 18" /></svg>),
			color: '#fff',
		},
		{
			label: __( 'Failed Imports', 'analogwp-library' ),
			value: stats.failed || 0,
			icon: (<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icons-tabler-outline icon-tabler-alert-triangle"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 9v4" /><path d="M10.363 3.591l-8.106 13.534a1.914 1.914 0 0 0 1.636 2.871h16.214a1.914 1.914 0 0 0 1.636 -2.87l-8.106 -13.536a1.914 1.914 0 0 0 -3.274 0" /><path d="M12 16h.01" /></svg>),
			color: '#fff',
		},
	];

	return (
		<div className="agwp-pro-stats-cards">
			{ cards.map( ( card, index ) => (
				<div
					key={ index }
					className="agwp-pro-stats-card"
					style={ { '--card-color': card.color } }
				>
					<div className="agwp-pro-stats-card__icon">{ card.icon }</div>
					<div className="agwp-pro-stats-card__content">
						<span className="agwp-pro-stats-card__value">
							{ card.value.toLocaleString() }
						</span>
						<span className="agwp-pro-stats-card__label">{ card.label }</span>
					</div>
				</div>
			) ) }
		</div>
	);
};

export default StatsCards;
