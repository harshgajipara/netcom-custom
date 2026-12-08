( function () {
	'use strict';

	const config = window.NetcomProjects;
	if ( ! config ) {
		return;
	}
	const i18n = config.i18n;

	const formatBudget = ( value ) =>
		new Intl.NumberFormat( document.documentElement.lang || undefined, {
			maximumFractionDigits: 2,
		} ).format( value );

	const el = ( tag, className, text ) => {
		const node = document.createElement( tag );
		if ( className ) {
			node.className = className;
		}
		if ( text !== undefined ) {
			node.textContent = text; // textContent => no XSS.
		}
		return node;
	};

	const createCard = ( project ) => {
		const card = el( 'article', 'nc-project-card' );
		card.dataset.projectId = project.id;

		if ( project.thumbnail ) {
			const img = el( 'img' );
			img.src = project.thumbnail;
			img.alt = project.title;
			img.loading = 'lazy';
			card.appendChild( img );
		}

		const heading = el( 'h3', 'nc-project-card__title' );
		const link = el( 'a', '', project.title );
		link.href = project.permalink;
		heading.appendChild( link );
		card.appendChild( heading );

		card.appendChild( el( 'span', 'nc-project-card__status', project.status_label ) );

		if ( project.client_name ) {
			card.appendChild( el( 'p', 'nc-project-card__meta', `${ i18n.client } ${ project.client_name }` ) );
		}
		if ( project.budget !== null && project.budget !== undefined ) {
			card.appendChild( el( 'p', 'nc-project-card__meta', `${ i18n.budget } ${ formatBudget( project.budget ) }` ) );
		}
		if ( project.excerpt ) {
			card.appendChild( el( 'p', 'nc-project-card__excerpt', project.excerpt ) );
		}

		return card;
	};

	const render = ( listEl, projects ) => {
		listEl.replaceChildren();

		if ( ! Array.isArray( projects ) || ! projects.length ) {
			listEl.appendChild( el( 'p', '', i18n.empty ) );
			return;
		}
		listEl.append( ...projects.map( createCard ) );
	};

	const fetchProjects = async () => {
		const body = new URLSearchParams( {
			action: config.action,
			nonce: config.nonce,
		} );

		const response = await fetch( config.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
			body,
		} );

		let json = null;
		try {
			json = await response.json();
		} catch ( e ) {
			// Non-JSON response; handled below.
		}

		if ( ! response.ok || ! json || ! json.success ) {
			throw new Error( ( json && json.data && json.data.message ) || i18n.error );
		}
		return json.data;
	};

	const init = ( root ) => {
		const button = root.querySelector( '[data-nc-load]' );
		const statusEl = root.querySelector( '[data-nc-status]' );
		const listEl = root.querySelector( '[data-nc-list]' );
		if ( ! button || ! statusEl || ! listEl ) {
			return;
		}

		button.addEventListener( 'click', async () => {
			button.disabled = true;
			listEl.setAttribute( 'aria-busy', 'true' );
			statusEl.textContent = i18n.loading;

			try {
				const data = await fetchProjects();
				render( listEl, data.projects );
				statusEl.textContent = i18n.showing.replace( '%d', data.count );
			} catch ( error ) {
				statusEl.textContent = error.message || i18n.error;
			} finally {
				button.disabled = false;
				listEl.removeAttribute( 'aria-busy' );
			}
		} );
	};

	document.addEventListener( 'DOMContentLoaded', () => {
		document.querySelectorAll( '[data-nc-projects]' ).forEach( init );
	} );
} )();
