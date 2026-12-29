<?php
/** Plot31a: optional, confirmed email notifications for direct replies to diary comments. */
defined( 'ABSPATH' ) || exit;

/** Never send mail to visitors from a staging copy of the site. */
function plot31a_diary_mail_enabled() {
    return 'production' === wp_get_environment_type() &&
        in_array( wp_parse_url( home_url(), PHP_URL_HOST ), array( 'plot31a.co.uk', 'www.plot31a.co.uk' ), true ) &&
        defined( 'PLOT31A_PUBLIC_ENABLED' ) && true === PLOT31A_PUBLIC_ENABLED;
}
function plot31a_diary_discussion_url( $url ) {
    $home = home_url( '/' );
    $url = is_string( $url ) ? wp_validate_redirect( esc_url_raw( $url ), $home ) : $home;
    // WordPress may return a root-relative URL from remove_query_arg().
    if ( str_starts_with( $url, '/' ) && ! str_starts_with( $url, '//' ) ) {
        $origin = wp_parse_url( $home, PHP_URL_SCHEME ) . '://' . wp_parse_url( $home, PHP_URL_HOST );
        $port = wp_parse_url( $home, PHP_URL_PORT );
        if ( $port ) $origin .= ':' . $port;
        $url = $origin . $url;
    }
    // Unlike an arbitrary redirect, a URL sent in email must be on this site.
    if ( wp_parse_url( $url, PHP_URL_HOST ) !== wp_parse_url( $home, PHP_URL_HOST ) ||
        ! in_array( wp_parse_url( $url, PHP_URL_SCHEME ), array( 'https', 'http' ), true ) ) {
        $url = $home;
    }
    $url = explode( '#', $url, 2 )[0];
    return remove_query_arg( array( 'plot31a_comment_status', 'plot31a_discussion', 'plot31a_subscribe' ), $url );
}
function plot31a_diary_email_fingerprint( $email ) {
    return hash_hmac( 'sha256', strtolower( trim( $email ) ), wp_salt( 'auth' ) );
}
function plot31a_diary_notification_meta( $email, $url, $opt_in ) {
    $meta = array( '_plot31a_diary_discussion_url' => plot31a_diary_discussion_url( $url ) );
    if ( $opt_in ) {
        $meta['_plot31a_diary_reply_state'] = 'pending';
        $meta['_plot31a_diary_reply_seed'] = bin2hex( random_bytes( 32 ) );
        $meta['_plot31a_diary_reply_email_hash'] = plot31a_diary_email_fingerprint( $email );
    }
    return $meta;
}
function plot31a_diary_notification_matches_email( $comment ) {
    if ( ! $comment || ! is_email( $comment->comment_author_email ) ) return false;
    $hash = get_comment_meta( $comment->comment_ID, '_plot31a_diary_reply_email_hash', true );
    return is_string( $hash ) && '' !== $hash && hash_equals( $hash, plot31a_diary_email_fingerprint( $comment->comment_author_email ) );
}
function plot31a_diary_notification_token( $id, $purpose ) {
    $seed = get_comment_meta( $id, '_plot31a_diary_reply_seed', true );
    if ( ! is_string( $seed ) || ! preg_match( '/^[a-f0-9]{64}$/D', $seed ) ) return '';
    return hash_hmac( 'sha256', $purpose . '|' . $id, $seed );
}
function plot31a_diary_notification_url( $id, $purpose ) {
    return add_query_arg( array(
        'action' => 'plot31a_diary_notification',
        'comment_id' => (int) $id,
        'purpose' => $purpose,
        'key' => plot31a_diary_notification_token( $id, $purpose ),
    ), admin_url( 'admin-post.php' ) );
}
function plot31a_diary_comment_link( $comment, $discussion_url ) {
    $url = plot31a_diary_discussion_url( $discussion_url );
    return add_query_arg( 'plot31a_discussion', (int) $comment->comment_post_ID, $url ) . '#plot31a-comment-' . (int) $comment->comment_ID;
}
function plot31a_diary_approved_comment( $id ) {
    $comment = get_comment( $id );
    return $comment && '1' === (string) $comment->comment_approved &&
        in_array( $comment->comment_type, array( '', 'comment' ), true ) ? $comment : null;
}

/** One email per newly approved comment; repeat approvals do not resend successful mail. */
function plot31a_diary_send_approved_notifications( $id ) {
    $comment = plot31a_diary_approved_comment( $id );
    if ( ! $comment || ! plot31a_diary_mail_enabled() || ! plot31a_diary_comment_target( (int) $comment->comment_post_ID ) ) return;
    if ( 'pending' === get_comment_meta( $id, '_plot31a_diary_reply_state', true ) &&
        plot31a_diary_notification_matches_email( $comment ) &&
        plot31a_diary_notification_token( $id, 'confirm' ) &&
        add_comment_meta( $id, '_plot31a_diary_confirmation_sent', '1', true ) ) {
        $confirm = plot31a_diary_notification_url( $id, 'confirm' );
        $stop = plot31a_diary_notification_url( $id, 'stop' );
        $message = "You requested email notifications for replies to your comment on Plot31a.\n\nConfirm your choice:\n" . $confirm .
            "\n\nIf you did not request this, ignore this email or cancel the request:\n" . $stop .
            "\n\nYou will not receive reply emails unless you confirm.";
        if ( ! wp_mail( $comment->comment_author_email, 'Plot31a — Confirm reply notifications', $message, array( 'Content-Type: text/plain; charset=UTF-8' ) ) ) {
            delete_comment_meta( $id, '_plot31a_diary_confirmation_sent' );
        }
    }

    if ( ! $comment->comment_parent ) return;
    $parent = plot31a_diary_approved_comment( (int) $comment->comment_parent );
    if ( ! $parent || (int) $parent->comment_post_ID !== (int) $comment->comment_post_ID ||
        'confirmed' !== get_comment_meta( $parent->comment_ID, '_plot31a_diary_reply_state', true ) ||
        ! plot31a_diary_notification_matches_email( $parent ) ||
        ! plot31a_diary_notification_token( $parent->comment_ID, 'stop' ) ||
        0 === strcasecmp( trim( $parent->comment_author_email ), trim( $comment->comment_author_email ) ) ) return;
    if ( ! add_comment_meta( $id, '_plot31a_diary_reply_sent', '1', true ) ) return;
    $url = plot31a_diary_comment_link( $comment, get_comment_meta( $parent->comment_ID, '_plot31a_diary_discussion_url', true ) );
    $stop = plot31a_diary_notification_url( $parent->comment_ID, 'stop' );
    $message = "There is a new approved reply to your comment on Plot31a.\n\nRead the reply:\n" . $url .
        "\n\nStop reply notifications for this comment:\n" . $stop .
        "\n\nThis is separate from any Plot31a newsletter subscription.";
    if ( ! wp_mail( $parent->comment_author_email, 'Plot31a — New reply to your comment', $message, array( 'Content-Type: text/plain; charset=UTF-8' ) ) ) {
        delete_comment_meta( $id, '_plot31a_diary_reply_sent' );
    }
}
add_action( 'wp_insert_comment', 'plot31a_diary_send_approved_notifications', 20, 1 );
add_action( 'transition_comment_status', function ( $new, $old, $comment ) {
    if ( 'approved' === $new && 'approved' !== $old ) plot31a_diary_send_approved_notifications( (int) $comment->comment_ID );
}, 20, 3 );

/** Confirmation/cancellation links require a second, explicit POST so mail scanners do not change settings. */
function plot31a_diary_change_notification() {
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if ( ! in_array( $method, array( 'GET', 'POST' ), true ) ) wp_die( 'Invalid request.', '', array( 'response' => 405 ) );
    $data = 'POST' === $method ? $_POST : $_GET;
    $id = plot31a_diary_id( 'comment_id', $data );
    $purpose = isset( $data['purpose'] ) && is_string( $data['purpose'] ) ? wp_unslash( $data['purpose'] ) : '';
    $key = isset( $data['key'] ) && is_string( $data['key'] ) ? wp_unslash( $data['key'] ) : '';
    $comment = get_comment( $id );
    $expected = in_array( $purpose, array( 'confirm', 'stop' ), true ) ? plot31a_diary_notification_token( $id, $purpose ) : '';
    if ( ! $id || ! $comment || ! $expected || ! preg_match( '/^[a-f0-9]{64}$/D', $key ) || ! hash_equals( $expected, $key ) ||
        ! in_array( get_post_type( $comment->comment_post_ID ), array( 'plot31a_event', 'plot31a_crop', 'plot31a_comp_entry' ), true ) ) {
        wp_die( 'This notification link is invalid or no longer available.', '', array( 'response' => 404 ) );
    }
    $state = get_comment_meta( $id, '_plot31a_diary_reply_state', true );
    $can_confirm = in_array( $state, array( 'pending', 'confirmed' ), true ) &&
        plot31a_diary_mail_enabled() && plot31a_diary_approved_comment( $id ) &&
        plot31a_diary_notification_matches_email( $comment ) && plot31a_diary_comment_target( (int) $comment->comment_post_ID );
    $message = 'confirm' === $purpose ? 'Confirm email notifications for replies to this comment.' : 'Stop email notifications for replies to this comment.';
    $show_form = true;
    if ( 'confirm' === $purpose && ! $can_confirm ) {
        $message = 'Reply notifications are no longer available for this comment.';
        $show_form = false;
    } elseif ( 'POST' === $method ) {
        $next = 'confirm' === $purpose ? 'confirmed' : 'stopped';
        // Compare previous state to avoid re-enabling a concurrent unsubscribe.
        if ( $state !== $next ) update_comment_meta( $id, '_plot31a_diary_reply_state', $next, $state );
        $current = get_comment_meta( $id, '_plot31a_diary_reply_state', true );
        if ( $current !== $next ) {
            $message = 'Your preference could not be changed. Please try again.';
        } else {
            $message = 'confirmed' === $next ? 'Reply notifications are confirmed. You will receive emails about future approved replies.' : 'Reply notifications have been stopped for this comment.';
        }
        $show_form = false;
    }
    nocache_headers();
    header( 'Content-Type: text/html; charset=UTF-8' );
    header( 'Referrer-Policy: no-referrer' );
    header( 'X-Robots-Tag: noindex, nofollow' );
    echo '<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Plot31a — Reply notifications</title><main style="font:18px/1.5 system-ui,sans-serif;max-width:36rem;margin:4rem auto;padding:1rem"><h1>Plot31a</h1><p>' . esc_html( $message ) . '</p>';
    if ( $show_form ) {
        echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="plot31a_diary_notification"><input type="hidden" name="comment_id" value="' . esc_attr( $id ) . '"><input type="hidden" name="purpose" value="' . esc_attr( $purpose ) . '"><input type="hidden" name="key" value="' . esc_attr( $key ) . '"><button style="font:inherit;padding:.6rem 1rem" type="submit">' . ( 'confirm' === $purpose ? 'Confirm notifications' : 'Stop notifications' ) . '</button></form>';
    }
    echo '<p><a href="' . esc_url( home_url( '/' ) ) . '">Return to Plot31a</a></p></main></html>';
    exit;
}
add_action( 'admin_post_plot31a_diary_notification', 'plot31a_diary_change_notification' );
add_action( 'admin_post_nopriv_plot31a_diary_notification', 'plot31a_diary_change_notification' );
