<?php
/** Build editable core blocks for previews, pages and template parts. */
defined( 'ABSPATH' ) || exit;

function dreamrs_get_starter_sites() {
	$sites  = dreamrs_starter_briefs();
	$labels = dreamrs_starter_labels();
	foreach ( $sites as $key => &$site ) {
		$base = 'dreamrs/collection-' . $key . '-';
		$site['home']   = $base . 'home';
		$site['header'] = $base . 'header';
		$site['footer'] = $base . 'footer';
		foreach ( array( 'catalog', 'story', 'contact' ) as $role ) {
			$site['pages'][ $role ] = array( 'title' => $labels[ $role ], 'pattern' => $base . $role );
		}
	}
	return $sites;
}

function dreamrs_starter_group( $class, $inside, $anchor = '', $wide = false ) {
	$attrs = array( 'className' => $class, 'layout' => array( 'type' => 'default' ) );
	if ( $wide ) {
		$attrs['align'] = 'full';
	}
	if ( $anchor ) {
		$attrs['anchor'] = $anchor;
	}
	return '<!-- wp:group ' . serialize_block_attributes( $attrs ) . ' --><div class="wp-block-group ' .
		( $wide ? 'alignfull ' : '' ) . esc_attr( $class ) . '"' . ( $anchor ? ' id="' . esc_attr( $anchor ) . '"' : '' ) .
		'>' . $inside . '</div><!-- /wp:group -->';
}

function dreamrs_starter_text( $value, $level = 0, $class = '' ) {
	$tag   = $level ? 'h' . $level : 'p';
	$block = $level ? 'heading' : 'paragraph';
	$attrs = array();
	if ( $level && 2 !== $level ) {
		$attrs['level'] = $level;
	}
	if ( $class ) {
		$attrs['className'] = $class;
	}
	$classes = trim( ( $level ? 'wp-block-heading ' : '' ) . $class );
	$text = str_replace( array( '[', ']' ), array( '&#91;', '&#93;' ), esc_html( $value ) );
	return '<!-- wp:' . $block . ( $attrs ? ' ' . serialize_block_attributes( $attrs ) : '' ) . ' --><' . $tag .
		( $classes ? ' class="' . esc_attr( $classes ) . '"' : '' ) . '>' . $text . '</' . $tag . '><!-- /wp:' . $block . ' -->';
}

function dreamrs_starter_image( $photo, $zoom = false ) {
	$attrs = array( 'sizeSlug' => 'large', 'linkDestination' => 'none' );
	if ( $zoom ) {
		$attrs['lightbox'] = array( 'enabled' => true );
	}
	return '<!-- wp:image ' . serialize_block_attributes( $attrs ) . ' --><figure class="wp-block-image size-large"><img src="' .
		esc_url( get_parent_theme_file_uri( 'assets/images/' . $photo[0] ) ) . '" alt="' . esc_attr( $photo[1] ) . '"/></figure><!-- /wp:image -->';
}

function dreamrs_starter_link( $label, $target ) {
	return '<!-- wp:buttons --><div class="wp-block-buttons"><!-- wp:button --><div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="' .
		esc_url( $target ) . '">' . str_replace( array( '[', ']' ), array( '&#91;', '&#93;' ), esc_html( $label ) ) .
		'</a></div><!-- /wp:button --></div><!-- /wp:buttons -->';
}

function dreamrs_starter_section( $site, $role ) {
	$labels = dreamrs_starter_labels();
	$photos = $site['photos'];
	$class  = 'cl-site cl-' . $site['design'] . ' cl-' . $role . ' cl-site-' . $site['key'];
	$button = dreamrs_starter_link( $site['cta'], '#cl-action' );
	$label  = dreamrs_starter_text( $site['title'], 0, 'cl-label' );
	$front  = ! empty( $site['one_page'] );
	$level  = $front ? 2 : 1;

	if ( 'header' === $role || 'footer' === $role ) {
		$name = '<!-- wp:site-logo {"width":52,"shouldSyncIcon":false} /--><!-- wp:site-title {"level":0} /-->';
		$bar  = dreamrs_starter_group( 'cl-brand', $name );
		if ( 'header' === $role ) {
			$bar .= '<!-- wp:navigation {"overlayMenu":"mobile"} /-->' . $button;
		} else {
			$bar .= dreamrs_starter_text( $site['headline'] ) . dreamrs_starter_link( $labels['catalog'], '#cl-catalog' );
		}
		return dreamrs_starter_group( $class, $bar, '', true );
	}

	if ( 'home' === $role ) {
		$copy = $label . dreamrs_starter_text( $site['headline'], 1 ) . dreamrs_starter_text( $site['summary'] ) . $button;
		$hero = dreamrs_starter_group( 'cl-hero', dreamrs_starter_group( 'cl-copy', $copy ) . dreamrs_starter_image( $photos[0] ) );
		if ( ! $front ) {
			$intro = dreamrs_starter_text( $labels['catalog'], 2 ) . dreamrs_starter_cards( $site, 3 ) .
				dreamrs_starter_link( $labels['catalog'], '#cl-catalog' );
			$story = dreamrs_starter_group( 'cl-feature', dreamrs_starter_image( $photos[4] ) .
				dreamrs_starter_group( 'cl-copy', dreamrs_starter_text( $site['heading'], 2 ) .
					dreamrs_starter_text( $site['body'] ) . dreamrs_starter_link( $labels['story'], '#cl-story' ) ) );
			$cards = dreamrs_starter_group( 'cl-panel', $intro );
			$hero .= in_array( $site['design'], array( 'journal', 'immersive', 'coast' ), true ) ? $story . $cards : $cards . $story;
		}
		return dreamrs_starter_group( $class, $hero, 'cl-front', true );
	}

	if ( 'catalog' === $role ) {
		$content = dreamrs_starter_text( $labels['catalog'], $level ) . dreamrs_starter_cards( $site, $level + 1 );
		$content = apply_filters( 'dreamrs_starter_catalog', $content, $site );
		$content .= $button;
	} elseif ( 'story' === $role ) {
		$copy = dreamrs_starter_text( $site['heading'], $level ) . dreamrs_starter_text( $site['body'] ) . $button;
		$content = dreamrs_starter_group( 'cl-feature', dreamrs_starter_image( $photos[4] ) . dreamrs_starter_group( 'cl-copy', $copy ) );
		$content .= dreamrs_starter_group( 'cl-strip', dreamrs_starter_image( $photos[5] ) . dreamrs_starter_image( $photos[0] ) );
	} else {
		$copy = dreamrs_starter_text( $site['cta'], $level ) . dreamrs_starter_text( $labels['notice'] );
		$form = '<!-- wp:shortcode -->' . $labels['form'] . '<!-- /wp:shortcode -->';
		$content = dreamrs_starter_group( 'cl-feature', dreamrs_starter_group( 'cl-copy', $copy . dreamrs_starter_image( $photos[5] ) ) .
			dreamrs_starter_group( 'cl-form', $form ) );
	}
	return dreamrs_starter_group( $class, $content, 'cl-' . $role, true );
}

function dreamrs_starter_cards( $site, $level ) {
	$cards = '';
	foreach ( $site['items'] as $index => $item ) {
		$cards .= dreamrs_starter_group( 'cl-card', dreamrs_starter_image( $site['photos'][ $index + 1 ] ) .
			dreamrs_starter_text( $item[0], $level, 'cl-item' ) . dreamrs_starter_text( $item[1] ) );
	}
	return dreamrs_starter_group( 'cl-cards', $cards );
}

function dreamrs_register_starter_sections() {
	static $registered = false;
	if ( $registered ) {
		return;
	}
	$registered = true;
	foreach ( dreamrs_get_starter_sites() as $site ) {
		foreach ( array( 'header', 'footer', 'home', 'catalog', 'story', 'contact' ) as $role ) {
			$pattern = $site[ $role ] ?? $site['pages'][ $role ]['pattern'];
			register_block_pattern( $pattern, array(
				'title'    => $site['title'] . ' / ' . ( $site['pages'][ $role ]['title'] ?? $role ),
				'inserter' => false,
				'content'  => dreamrs_starter_section( $site, $role ),
			) );
		}
	}
}
