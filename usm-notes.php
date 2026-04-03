<?php
/**
 * Plugin Name: USM Notes
 * Plugin URI:  https://usm.md/
 * Description: Plugin pentru gestionarea notițelor personale cu priorități și date de reamintire.
 * Version:     1.0.0
 * Author:      Potîngă Sorin
 * Author URI:  https://usm.md/
 * License:     GPL-2.0+
 * Text Domain: usm-notes
 */

// Protecție: blochează accesul direct la fișier
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/* ==========================================================================
   PASUL 3 — Înregistrarea Custom Post Type (CPT) "Notițe"
   ========================================================================== */

function usm_notes_register_cpt() {
    $labels = array(
        'name'               => __( 'Notițe', 'usm-notes' ),
        'singular_name'      => __( 'Notiță', 'usm-notes' ),
        'add_new'            => __( 'Adaugă notiță', 'usm-notes' ),
        'add_new_item'       => __( 'Adaugă notiță nouă', 'usm-notes' ),
        'edit_item'          => __( 'Editează notița', 'usm-notes' ),
        'new_item'           => __( 'Notiță nouă', 'usm-notes' ),
        'view_item'          => __( 'Vizualizează notița', 'usm-notes' ),
        'search_items'       => __( 'Caută notițe', 'usm-notes' ),
        'not_found'          => __( 'Nu s-au găsit notițe', 'usm-notes' ),
        'not_found_in_trash' => __( 'Nu s-au găsit notițe în coș', 'usm-notes' ),
        'all_items'          => __( 'Toate notițele', 'usm-notes' ),
        'menu_name'          => __( 'Notițe', 'usm-notes' ),
    );

    $args = array(
        'labels'             => $labels,
        'public'             => true,
        'publicly_queryable' => true,
        'show_ui'            => true,
        'show_in_menu'       => true,
        'query_var'          => true,
        'rewrite'            => array( 'slug' => 'usm-notes' ),
        'capability_type'    => 'post',
        'has_archive'        => true,       // pagină de arhivă
        'hierarchical'       => false,
        'menu_position'      => 5,
        'menu_icon'          => 'dashicons-clipboard', // pictogramă în admin
        'supports'           => array(
            'title',       // titlu
            'editor',      // editor conținut
            'author',      // autor
            'thumbnail',   // miniatură
        ),
    );

    register_post_type( 'usm_note', $args );
}
add_action( 'init', 'usm_notes_register_cpt' );


/* ==========================================================================
   PASUL 4 — Înregistrarea taxonomiei personalizate "Prioritate"
   ========================================================================== */

function usm_notes_register_taxonomy() {
    $labels = array(
        'name'              => __( 'Priorități', 'usm-notes' ),
        'singular_name'     => __( 'Prioritate', 'usm-notes' ),
        'search_items'      => __( 'Caută priorități', 'usm-notes' ),
        'all_items'         => __( 'Toate prioritățile', 'usm-notes' ),
        'parent_item'       => __( 'Prioritate părinte', 'usm-notes' ),
        'parent_item_colon' => __( 'Prioritate părinte:', 'usm-notes' ),
        'edit_item'         => __( 'Editează prioritatea', 'usm-notes' ),
        'update_item'       => __( 'Actualizează prioritatea', 'usm-notes' ),
        'add_new_item'      => __( 'Adaugă prioritate nouă', 'usm-notes' ),
        'new_item_name'     => __( 'Nume prioritate nouă', 'usm-notes' ),
        'menu_name'         => __( 'Priorități', 'usm-notes' ),
    );

    $args = array(
        'hierarchical'      => true,   // ierarhică, precum categoriile
        'labels'            => $labels,
        'show_ui'           => true,
        'show_admin_column' => true,
        'query_var'         => true,
        'public'            => true,
        'rewrite'           => array( 'slug' => 'priority' ),
    );

    // Legăm taxonomia de CPT-ul "usm_note"
    register_taxonomy( 'usm_priority', array( 'usm_note' ), $args );
}
add_action( 'init', 'usm_notes_register_taxonomy' );


/* ==========================================================================
   PASUL 5 — Metabox pentru data de reamintire (Due Date)
   ========================================================================== */

/**
 * 5.1 — Adaugă metabox-ul în editorul CPT-ului
 */
function usm_notes_add_metabox() {
    add_meta_box(
        'usm_notes_due_date',           // ID unic
        __( 'Dată de reamintire', 'usm-notes' ), // titlu
        'usm_notes_metabox_callback',   // funcție de randare
        'usm_note',                     // CPT asociat
        'side',                         // poziție (lateral)
        'high'                          // prioritate
    );
}
add_action( 'add_meta_boxes', 'usm_notes_add_metabox' );

/**
 * 5.2 — Randează conținutul metabox-ului (câmp dată + nonce)
 */
function usm_notes_metabox_callback( $post ) {
    // Generare nonce pentru securitate
    wp_nonce_field( 'usm_notes_save_due_date', 'usm_notes_nonce' );

    // Preia valoarea salvată anterior
    $due_date = get_post_meta( $post->ID, '_usm_due_date', true );

    // Afișăm mesajul de eroare dacă există (setat de funcția de salvare)
    $error = get_transient( 'usm_notes_error_' . $post->ID );
    if ( $error ) {
        echo '<p style="color:red; font-weight:bold;">' . esc_html( $error ) . '</p>';
        delete_transient( 'usm_notes_error_' . $post->ID );
    }

    // Data de azi (pentru validare min în HTML)
    $today = date( 'Y-m-d' );
    ?>
    <p>
        <label for="usm_due_date">
            <strong><?php _e( 'Data de reamintire *', 'usm-notes' ); ?></strong>
        </label>
    </p>
    <p>
        <input
            type="date"
            id="usm_due_date"
            name="usm_due_date"
            value="<?php echo esc_attr( $due_date ); ?>"
            min="<?php echo esc_attr( $today ); ?>"
            required
            style="width:100%;"
        />
    </p>
    <p style="color:#666; font-size:12px;">
        <?php _e( 'Câmp obligatoriu. Data nu poate fi în trecut.', 'usm-notes' ); ?>
    </p>
    <?php
}

/**
 * 5.3 — Salvează valoarea datei la salvarea postării
 */
function usm_notes_save_due_date( $post_id ) {
    // 1. Verificare nonce
    if ( ! isset( $_POST['usm_notes_nonce'] ) ||
         ! wp_verify_nonce( $_POST['usm_notes_nonce'], 'usm_notes_save_due_date' ) ) {
        return;
    }

    // 2. Evită salvarea automată (autosave)
    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
        return;
    }

    // 3. Verifică permisiunile utilizatorului
    if ( ! current_user_can( 'edit_post', $post_id ) ) {
        return;
    }

    // 4. Verifică că tipul de postare este corect
    if ( get_post_type( $post_id ) !== 'usm_note' ) {
        return;
    }

    // 5. Validare câmp obligatoriu
    if ( empty( $_POST['usm_due_date'] ) ) {
        set_transient( 'usm_notes_error_' . $post_id, __( 'Eroare: Data de reamintire este obligatorie!', 'usm-notes' ), 30 );
        return;
    }

    $due_date = sanitize_text_field( $_POST['usm_due_date'] );

    // 6. Validare: data nu poate fi în trecut
    $today     = date( 'Y-m-d' );
    if ( $due_date < $today ) {
        set_transient( 'usm_notes_error_' . $post_id, __( 'Eroare: Data de reamintire nu poate fi în trecut!', 'usm-notes' ), 30 );
        return;
    }

    // 7. Salvare în baza de date
    update_post_meta( $post_id, '_usm_due_date', $due_date );
}
add_action( 'save_post', 'usm_notes_save_due_date' );

/**
 * 5.4 — Afișează coloana "Due Date" în lista CPT-ului din admin
 */
function usm_notes_add_columns( $columns ) {
    $columns['usm_due_date'] = __( 'Dată reamintire', 'usm-notes' );
    return $columns;
}
add_filter( 'manage_usm_note_posts_columns', 'usm_notes_add_columns' );

function usm_notes_fill_columns( $column, $post_id ) {
    if ( $column === 'usm_due_date' ) {
        $due_date = get_post_meta( $post_id, '_usm_due_date', true );
        echo $due_date ? esc_html( $due_date ) : '—';
    }
}
add_action( 'manage_usm_note_posts_custom_column', 'usm_notes_fill_columns', 10, 2 );


/* ==========================================================================
   PASUL 6 — Shortcode [usm_notes priority="X" before_date="YYYY-MM-DD"]
   ========================================================================== */

/**
 * Procesează shortcode-ul și returnează HTML cu lista notițelor.
 *
 * Utilizare:
 *   [usm_notes]                                  – toate notițele
 *   [usm_notes priority="high"]                  – filtrare după prioritate
 *   [usm_notes before_date="2025-04-30"]         – filtrare după dată
 *   [usm_notes priority="high" before_date="…"]  – ambele filtre
 */
function usm_notes_shortcode( $atts ) {
    // Valori implicite (null = fără filtru)
    $atts = shortcode_atts( array(
        'priority'    => '',
        'before_date' => '',
    ), $atts, 'usm_notes' );

    // Construim argumentele WP_Query
    $query_args = array(
        'post_type'      => 'usm_note',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'orderby'        => 'meta_value',
        'meta_key'       => '_usm_due_date',
        'order'          => 'ASC',
    );

    // Filtru după taxonomie "Prioritate"
    if ( ! empty( $atts['priority'] ) ) {
        $query_args['tax_query'] = array(
            array(
                'taxonomy' => 'usm_priority',
                'field'    => 'slug',
                'terms'    => sanitize_text_field( $atts['priority'] ),
            ),
        );
    }

    // Filtru după dată (înainte de before_date)
    if ( ! empty( $atts['before_date'] ) ) {
        $query_args['meta_query'] = array(
            array(
                'key'     => '_usm_due_date',
                'value'   => sanitize_text_field( $atts['before_date'] ),
                'compare' => '<=',
                'type'    => 'DATE',
            ),
        );
    }

    $notes_query = new WP_Query( $query_args );

    // Stiluri inline pentru lista de notițe
    ob_start();
    ?>
    <style>
        .usm-notes-list {
            display: grid;
            gap: 1.2rem;
            margin: 1.5rem 0;
            padding: 0;
            list-style: none;
        }
        .usm-note-card {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-left: 5px solid #4f46e5;
            border-radius: 8px;
            padding: 1.2rem 1.5rem;
            box-shadow: 0 2px 6px rgba(0,0,0,.06);
        }
        .usm-note-card h3 {
            margin: 0 0 .5rem;
            font-size: 1.1rem;
            color: #1e293b;
        }
        .usm-note-card h3 a {
            text-decoration: none;
            color: inherit;
        }
        .usm-note-card h3 a:hover { color: #4f46e5; }
        .usm-note-meta {
            display: flex;
            flex-wrap: wrap;
            gap: .6rem;
            font-size: .82rem;
            color: #64748b;
            margin-top: .5rem;
        }
        .usm-note-priority {
            background: #ede9fe;
            color: #4f46e5;
            padding: 2px 8px;
            border-radius: 12px;
            font-weight: 600;
            text-transform: capitalize;
        }
        .usm-note-priority.high   { background:#fee2e2; color:#dc2626; }
        .usm-note-priority.medium { background:#fef9c3; color:#ca8a04; }
        .usm-note-priority.low    { background:#dcfce7; color:#16a34a; }
        .usm-note-date { font-style: italic; }
        .usm-notes-empty {
            background: #f8fafc;
            border: 1px dashed #cbd5e1;
            border-radius: 8px;
            padding: 2rem;
            text-align: center;
            color: #64748b;
        }
    </style>
    <?php

    if ( ! $notes_query->have_posts() ) {
        echo '<div class="usm-notes-empty">' .
             esc_html__( 'Nu există notițe cu parametrii specificați', 'usm-notes' ) .
             '</div>';
    } else {
        echo '<ul class="usm-notes-list">';
        while ( $notes_query->have_posts() ) {
            $notes_query->the_post();
            $due_date   = get_post_meta( get_the_ID(), '_usm_due_date', true );
            $priorities = get_the_terms( get_the_ID(), 'usm_priority' );
            $prio_name  = '';
            $prio_slug  = '';
            if ( $priorities && ! is_wp_error( $priorities ) ) {
                $prio_name = $priorities[0]->name;
                $prio_slug = $priorities[0]->slug;
            }
            ?>
            <li class="usm-note-card">
                <h3><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
                <div class="usm-note-meta">
                    <?php if ( $prio_name ) : ?>
                        <span class="usm-note-priority <?php echo esc_attr( $prio_slug ); ?>">
                            <?php echo esc_html( $prio_name ); ?>
                        </span>
                    <?php endif; ?>
                    <?php if ( $due_date ) : ?>
                        <span class="usm-note-date">
                            📅 <?php echo esc_html( $due_date ); ?>
                        </span>
                    <?php endif; ?>
                </div>
            </li>
            <?php
        }
        echo '</ul>';
        wp_reset_postdata();
    }

    return ob_get_clean();
}
add_shortcode( 'usm_notes', 'usm_notes_shortcode' );