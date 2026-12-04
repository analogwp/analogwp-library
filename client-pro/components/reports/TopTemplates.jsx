/**
 * Top Templates Component
 *
 * Displays most imported templates list.
 *
 * @package AnalogWP\CustomLibrary\Pro
 */

import { __ } from '@wordpress/i18n';

/**
 * Top Templates component.
 *
 * @param {Object} props           Component props.
 * @param {Array}  props.templates Array of top template data.
 * @return {JSX.Element} TopTemplates component.
 */
const TopTemplates = ( { templates } ) => {
	return (
		<div className="agwp-pro-top-templates">
			<h3>{ __( 'Top Templates', 'analogwp-library' ) }</h3>

			{ templates.length === 0 ? (
				<p className="agwp-pro-top-templates__empty">
					{ __( 'No data available.', 'analogwp-library' ) }
				</p>
			) : (
				<ul className="agwp-pro-top-templates__list">
					{ templates.map( ( template, index ) => (
						<li key={ template.template_id } className="agwp-pro-top-templates__item">
							<span className="agwp-pro-top-templates__rank">
								{ index + 1 }
							</span>
							<div className="agwp-pro-top-templates__info">
								<span className="agwp-pro-top-templates__title">
									{ template.template_title }
								</span>
								<span className="agwp-pro-top-templates__id">
									#{ template.template_id }
								</span>
							</div>
							<span className="agwp-pro-top-templates__count">
								{ template.import_count.toLocaleString() }
							</span>
						</li>
					) ) }
				</ul>
			) }
		</div>
	);
};

export default TopTemplates;
