<?php
/**
 * DB Email + Thank-You Block — Phase 3
 *
 * Included via require_once from db-custom-blocks.php.
 *
 * PART A — Branded Email System
 *   db_mail_wrap(), db_send_branded_email()
 *   db_mail_send_sale_receipt(), db_mail_send_admin_alert()
 *   db_mail_send_payment_failed(), db_mail_send_payment_failed_admin()
 *   db_mail_send_offer_ack()
 *   CF7 wpcf7_mail_components filter
 *
 * PART B — Thank-You Page
 *   the_content filter (thank-you page), db_ty_html(), db_ty_styles()
 *   [db_thankyou] shortcode
 *
 * @package DomainBrothers
 */

defined( 'ABSPATH' ) || exit;

/* ===========================================================
   PART A — BRANDED EMAIL SYSTEM
   =========================================================== */

/* -----------------------------------------------------------
   A1. db_mail_wrap() — returns a full branded HTML email string
   ----------------------------------------------------------- */

if ( ! function_exists( 'db_mail_wrap' ) ) {
	function db_mail_wrap( $subject, $body_html, $from_name = 'Domain Brothers', $from_email = 'sales@domainbrothers.com' ) {
		$year      = gmdate( 'Y' );
		$title_esc = esc_html( $subject );
		$name_esc  = esc_html( $from_name );
		$contact   = esc_url( db_rf_link( 'billing-help' ) );

		$html  = '<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">';
		$html .= '<html xmlns="http://www.w3.org/1999/xhtml"><head>';
		$html .= '<meta http-equiv="Content-Type" content="text/html; charset=UTF-8">';
		$html .= '<meta name="viewport" content="width=device-width, initial-scale=1.0">';
		$html .= '<title>' . $title_esc . '</title>';
		$html .= '</head>';
		$html .= '<body style="margin:0;padding:0;background-color:#f4f6f9;font-family:-apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,Helvetica,Arial,sans-serif;">';

		// Outer table
		$html .= '<table class="db-email-wrapper" border="0" cellpadding="0" cellspacing="0" width="100%" style="background-color:#f4f6f9;padding:40px 20px;">';
		$html .= '<tr><td align="center">';

		// Container
		$html .= '<table border="0" cellpadding="0" cellspacing="0" width="100%" style="max-width:600px;background-color:#ffffff;border-radius:12px;overflow:hidden;box-shadow:0 2px 12px rgba(0,0,0,0.08);">';

		// Header — dark navy #08173A as specified
		$html .= '<tr><td style="background-color:#08173A;padding:32px 40px;text-align:center;">';
		$html .= '<h1 style="margin:0 0 6px 0;font-size:26px;font-weight:700;color:#ffffff;letter-spacing:-0.03em;">' . $name_esc . '</h1>';
		$html .= '<p style="margin:0;font-size:12px;color:rgba(255,255,255,0.60);letter-spacing:0.10em;text-transform:uppercase;">Premium Domain Brokerage</p>';
		$html .= '</td></tr>';

		// Body
		$html .= '<tr><td style="padding:36px 40px;background-color:#ffffff;font-size:15px;line-height:1.68;color:#374151;">';
		$html .= $body_html;
		$html .= '</td></tr>';

		// Footer
		$html .= '<tr><td style="background-color:#f8f9fb;padding:24px 40px;border-top:1px solid #e5e7eb;text-align:center;">';
		$html .= '<p style="margin:0 0 6px 0;font-size:13px;color:#9ca3af;">&copy; ' . esc_html( $year ) . ' Domain Brothers. All rights reserved.</p>';
		$html .= '<p style="margin:0;font-size:12px;color:#c4c9d4;">You received this email because of a transaction or inquiry with Domain Brothers. ';
		$html .= 'Received in error? <a href="' . $contact . '" style="color:#6b7280;text-decoration:underline;">Contact us</a>.</p>';
		$html .= '</td></tr>';

		$html .= '</table>'; // container
		$html .= '</td></tr></table>'; // outer
		$html .= '</body></html>';

		return $html;
	}
}

/* -----------------------------------------------------------
   A2. db_send_branded_email() — wraps and sends via wp_mail()
   ----------------------------------------------------------- */

if ( ! function_exists( 'db_send_branded_email' ) ) {
	function db_send_branded_email( $to, $subject, $body_html, $reply_to = '' ) {
		$from_name  = defined( 'DB_SG_NAME' ) ? DB_SG_NAME : 'Domain Brothers';
		$from_email = defined( 'DB_SG_FROM' ) ? DB_SG_FROM : 'sales@domainbrothers.com';

		$wrapped = db_mail_wrap( $subject, $body_html, $from_name, $from_email );

		$headers = array(
			'Content-Type: text/html; charset=UTF-8',
			'From: ' . $from_name . ' <' . $from_email . '>',
		);
		if ( $reply_to && is_email( $reply_to ) ) {
			$headers[] = 'Reply-To: ' . $reply_to;
		}

		return wp_mail( $to, $subject, $wrapped, $headers );
	}
}

/* -----------------------------------------------------------
   A3. db_mail_send_sale_receipt() — customer purchase / plan receipt
   ----------------------------------------------------------- */

if ( ! function_exists( 'db_mail_send_sale_receipt' ) ) {
	function db_mail_send_sale_receipt( $to_email, $domain, $amount_usd, $type = 'full', $plan_months = 0 ) {
		$domain_safe = esc_html( $domain );
		$amount_fmt  = '$' . number_format( (float) $amount_usd, 2 );
		$type_label  = ( 'plan' === $type ) ? 'Payment Plan' : 'Full Purchase';
		$date_str    = gmdate( 'F j, Y' );
		$subject     = 'Your domain ' . $domain . ' is secured — Domain Brothers';
		if ( function_exists( 'db_mail_send' ) ) {
			if ( 'plan' === $type ) {
				$monthly = ( $plan_months > 0 ) ? '$' . number_format( (float) $amount_usd / (int) $plan_months, 2 ) : $amount_fmt;
				$r = db_mail_send( 'plan_started', $to_email, array(
					'domain' => $domain, 'amount' => $monthly, 'months' => (string) (int) $plan_months,
					'rate' => ( db_plan_rate( $plan_months ) > 0 ? rtrim( rtrim( number_format( db_plan_rate( $plan_months ), 1 ), '0' ), '.' ) . '% interest' : '0% interest' ),
					'total' => $amount_fmt, 'schedule_html' => '', 'terms_html' => function_exists( 'db_plan_terms_html' ) ? '<p style="font-size:13px">' . db_plan_terms_html() . '</p>' : '',
					'reminder_days' => (string) ( defined( 'DB_PLAN_REMIND_DAYS' ) ? DB_PLAN_REMIND_DAYS : 3 ),
				), 'sales@domainbrothers.com' );
			} else {
				$r = db_mail_send( 'purchase_full', $to_email, array( 'domain' => $domain, 'amount' => $amount_fmt, 'date' => $date_str, 'type' => $type_label ), 'sales@domainbrothers.com' );
			}
			if ( null !== $r ) {
				return $r;
			}
		}

		// Order summary table (inline CSS for Gmail compatibility)
		$tbl  = '<table border="0" cellpadding="0" cellspacing="0" width="100%" style="border-collapse:collapse;margin:20px 0;">';
		$tbl .= '<tr><th colspan="2" style="padding:10px 14px;text-align:left;font-size:12px;text-transform:uppercase;letter-spacing:0.07em;color:#6b7280;background:#f8f9fb;border-bottom:1px solid #e5e7eb;">Order Summary</th></tr>';
		foreach ( array( 'Domain' => $domain_safe, 'Amount' => esc_html( $amount_fmt ), 'Type' => esc_html( $type_label ), 'Date' => esc_html( $date_str ) ) as $label => $val ) {
			$tbl .= '<tr><td style="padding:9px 14px;font-size:14px;color:#6b7280;border-bottom:1px solid #f3f4f6;width:40%;">' . esc_html( $label ) . '</td>';
			$tbl .= '<td style="padding:9px 14px;font-size:14px;color:#111827;font-weight:600;border-bottom:1px solid #f3f4f6;text-align:right;">' . $val . '</td></tr>';
		}
		$tbl .= '</table>';

		// "What happens next" steps
		$steps_html  = '<h3 style="margin:24px 0 12px;font-size:16px;font-weight:700;color:#111827;">What Happens Next</h3>';
		$steps_html .= '<table border="0" cellpadding="0" cellspacing="0" width="100%">';
		$steps = array(
			array( 'n' => 1, 'title' => 'Transfer initiated',         'sub' => 'Our team starts the domain transfer within 1 business day.' ),
			array( 'n' => 2, 'title' => 'Authorization email sent',   'sub' => 'You receive a transfer authorization email to approve the move.' ),
			array( 'n' => 3, 'title' => 'Domain live in your account','sub' => 'Once approved, transfer completes within 2&ndash;5 days.' ),
		);
		foreach ( $steps as $s ) {
			$steps_html .= '<tr><td valign="top" style="padding:8px 0;width:36px;">';
			$steps_html .= '<span style="display:inline-block;width:26px;height:26px;border-radius:50%;background:#08173A;color:#fff;font-size:12px;font-weight:700;text-align:center;line-height:26px;">' . esc_html( (string) $s['n'] ) . '</span>';
			$steps_html .= '</td><td valign="top" style="padding:8px 0 8px 10px;">';
			$steps_html .= '<strong style="color:#111827;">' . esc_html( $s['title'] ) . '</strong><br>';
			$steps_html .= '<span style="font-size:13px;color:#6b7280;">' . $s['sub'] . '</span></td></tr>';
		}
		$steps_html .= '</table>';

		if ( 'plan' === $type ) {
			$monthly    = ( $plan_months > 0 ) ? '$' . number_format( (float) $amount_usd / (int) $plan_months, 2 ) : $amount_fmt;
			$body  = '<p style="font-size:20px;font-weight:700;color:#111827;margin:0 0 12px;">Your payment plan is active!</p>';
			$body .= '<p>Your plan for <strong>' . $domain_safe . '</strong> is now active &mdash; <strong>' . esc_html( $monthly ) . '/month</strong> over <strong>' . (int) $plan_months . ' months</strong>, ' . ( db_plan_rate( $plan_months ) > 0 ? esc_html( rtrim( rtrim( number_format( db_plan_rate( $plan_months ), 1 ), '0' ), '.' ) ) . '% interest' : '0% interest' ) . '.</p>';
			$body .= '<p>Installments bill automatically each month, and we\'ll send a reminder before each one. Domain transfer begins right after your final payment.</p>';
		} else {
			$body  = '<p style="font-size:20px;font-weight:700;color:#111827;margin:0 0 12px;">Congratulations! Your purchase is confirmed.</p>';
			$body .= '<p>Your purchase of <strong>' . $domain_safe . '</strong> for <strong>' . esc_html( $amount_fmt ) . '</strong> is confirmed. Our team will initiate the domain transfer within 1&ndash;2 business days.</p>';
			$body .= '<p>You will receive transfer instructions at this email address. Contact us at <a href="mailto:sales@domainbrothers.com" style="color:#0a6ed1;">sales@domainbrothers.com</a> with any questions.</p>';
		}

		$body .= $tbl . $steps_html;
		$body .= '<p style="margin-top:20px;font-size:13px;color:#6b7280;">Questions? Reply to this email or write to <a href="mailto:sales@domainbrothers.com" style="color:#0a6ed1;">sales@domainbrothers.com</a>.</p>';

		return db_send_branded_email( $to_email, $subject, $body );
	}
}

/* -----------------------------------------------------------
   A4. db_mail_send_admin_alert() — internal sale notification
   ----------------------------------------------------------- */

if ( ! function_exists( 'db_mail_send_admin_alert' ) ) {
	function db_mail_send_admin_alert( $domain, $amount_usd, $type, $customer_email, $plan_months = 0 ) {
		$admin_email = defined( 'DB_SG_FROM' ) ? DB_SG_FROM : 'sales@domainbrothers.com';
		$amount_fmt  = '$' . number_format( (float) $amount_usd, 2 );
		$type_label  = ( 'plan' === $type ) ? 'Payment Plan' : 'Full Purchase';
		$subject     = 'DOMAIN SOLD: ' . $domain . ' — ' . $amount_fmt . ' (' . $type_label . ')';
		$date_str    = gmdate( 'Y-m-d H:i:s T' );
		if ( function_exists( 'db_mail_send' ) ) {
			$r = db_mail_send( 'admin_sale', $admin_email, array( 'domain' => $domain, 'amount' => $amount_fmt, 'type' => $type_label . ( $plan_months > 0 ? ' (' . (int) $plan_months . ' months)' : '' ), 'customer' => $customer_email, 'time' => $date_str, 'admin_url' => admin_url() ) );
			if ( null !== $r ) {
				return $r;
			}
		}

		$rows = array(
			'Domain'         => esc_html( $domain ),
			'Customer Email' => esc_html( $customer_email ),
			'Amount'         => esc_html( $amount_fmt ),
			'Type'           => esc_html( $type_label ),
			'Date / Time'    => esc_html( $date_str ),
		);
		if ( $plan_months > 0 ) {
			$rows['Plan Months'] = esc_html( (string) $plan_months );
		}

		$tbl  = '<table border="0" cellpadding="0" cellspacing="0" width="100%" style="border-collapse:collapse;margin:20px 0;">';
		$tbl .= '<tr><th colspan="2" style="padding:10px 14px;text-align:left;font-size:12px;text-transform:uppercase;letter-spacing:0.07em;color:#6b7280;background:#f8f9fb;border-bottom:1px solid #e5e7eb;">Sale Details</th></tr>';
		foreach ( $rows as $label => $val ) {
			$tbl .= '<tr><td style="padding:9px 14px;font-size:14px;color:#6b7280;border-bottom:1px solid #f3f4f6;width:38%;">' . esc_html( $label ) . '</td>';
			$tbl .= '<td style="padding:9px 14px;font-size:14px;color:#111827;font-weight:600;border-bottom:1px solid #f3f4f6;">' . $val . '</td></tr>';
		}
		$tbl .= '</table>';

		$body  = '<p style="font-size:20px;font-weight:700;color:#137a3e;margin:0 0 12px;">&#127881; Domain Sold!</p>';
		$body .= '<p>A new domain sale has been recorded. Review the details below and initiate the transfer process.</p>';
		$body .= $tbl;
		$body .= '<p style="margin-top:20px;"><a href="' . esc_url( admin_url() ) . '" style="display:inline-block;background:#08173A;color:#ffffff;text-decoration:none;padding:12px 24px;border-radius:8px;font-weight:600;font-size:14px;">View WP Admin &rarr;</a></p>';

		return db_send_branded_email( $admin_email, $subject, $body );
	}
}

/* -----------------------------------------------------------
   A5. db_mail_send_payment_failed() — payment failed, to customer
   ----------------------------------------------------------- */

if ( ! function_exists( 'db_mail_send_payment_failed' ) ) {
	function db_mail_send_payment_failed( $to_email, $domain, $amount_usd ) {
		$domain_safe = esc_html( $domain );
		$amount_fmt  = '$' . number_format( (float) $amount_usd, 2 );
		$subject     = 'Action needed: Payment failed for ' . $domain;
		$domain_url  = esc_url( home_url( '/' ) );
		if ( function_exists( 'db_mail_send' ) ) {
			$r = db_mail_send( 'payment_failed', $to_email, array( 'domain' => $domain, 'amount' => $amount_fmt, 'update_url' => home_url( '/' ) ), 'sales@domainbrothers.com' );
			if ( null !== $r ) {
				return $r;
			}
		}

		$body  = '<p style="font-size:20px;font-weight:700;color:#c0392b;margin:0 0 12px;">&#9888; Payment Failed</p>';
		$body .= '<p>We were unable to process your payment of <strong>' . esc_html( $amount_fmt ) . '</strong> for <strong>' . $domain_safe . '</strong>.</p>';
		$body .= '<p>Please update your payment method to avoid any disruption to your payment plan and to maintain your reservation on this domain.</p>';
		$body .= '<p style="margin:24px 0;"><a href="' . $domain_url . '" style="display:inline-block;background:#c0392b;color:#ffffff;text-decoration:none;padding:12px 24px;border-radius:8px;font-weight:600;font-size:14px;">Update Payment Method &rarr;</a></p>';
		$body .= '<p style="font-size:13px;color:#6b7280;">Believe this is an error? Contact us at <a href="mailto:sales@domainbrothers.com" style="color:#0a6ed1;">sales@domainbrothers.com</a> immediately.</p>';

		return db_send_branded_email( $to_email, $subject, $body );
	}
}

/* -----------------------------------------------------------
   A6. db_mail_send_payment_failed_admin() — payment failed, to admin
   ----------------------------------------------------------- */

if ( ! function_exists( 'db_mail_send_payment_failed_admin' ) ) {
	function db_mail_send_payment_failed_admin( $domain, $customer_email, $amount_usd ) {
		$admin_email = defined( 'DB_SG_FROM' ) ? DB_SG_FROM : 'sales@domainbrothers.com';
		$amount_fmt  = '$' . number_format( (float) $amount_usd, 2 );
		$subject     = 'PAYMENT FAILED: ' . $domain . ' — ' . $amount_fmt;
		$date_str    = gmdate( 'Y-m-d H:i:s T' );
		if ( function_exists( 'db_mail_send' ) ) {
			$r = db_mail_send( 'admin_payment_failed', $admin_email, array( 'domain' => $domain, 'amount' => $amount_fmt, 'customer' => $customer_email, 'time' => $date_str, 'admin_url' => admin_url() ) );
			if ( null !== $r ) {
				return $r;
			}
		}

		$tbl  = '<table border="0" cellpadding="0" cellspacing="0" width="100%" style="border-collapse:collapse;margin:20px 0;">';
		$tbl .= '<tr><td style="padding:9px 14px;font-size:14px;color:#6b7280;border-bottom:1px solid #f3f4f6;width:38%;">Domain</td><td style="padding:9px 14px;font-size:14px;color:#111827;font-weight:600;border-bottom:1px solid #f3f4f6;">' . esc_html( $domain ) . '</td></tr>';
		$tbl .= '<tr><td style="padding:9px 14px;font-size:14px;color:#6b7280;border-bottom:1px solid #f3f4f6;">Customer</td><td style="padding:9px 14px;font-size:14px;color:#111827;font-weight:600;border-bottom:1px solid #f3f4f6;">' . esc_html( $customer_email ) . '</td></tr>';
		$tbl .= '<tr><td style="padding:9px 14px;font-size:14px;color:#6b7280;border-bottom:1px solid #f3f4f6;">Failed Amount</td><td style="padding:9px 14px;font-size:14px;color:#c0392b;font-weight:700;border-bottom:1px solid #f3f4f6;">' . esc_html( $amount_fmt ) . '</td></tr>';
		$tbl .= '<tr><td style="padding:9px 14px;font-size:14px;color:#6b7280;">Date / Time</td><td style="padding:9px 14px;font-size:14px;color:#111827;font-weight:600;">' . esc_html( $date_str ) . '</td></tr>';
		$tbl .= '</table>';

		$body  = '<p style="font-size:20px;font-weight:700;color:#c0392b;margin:0 0 12px;">&#9888; Payment Failed</p>';
		$body .= '<p>A payment plan payment has failed. The customer has been notified automatically. Please follow up if needed.</p>';
		$body .= $tbl;
		$body .= '<p style="margin-top:20px;"><a href="' . esc_url( admin_url() ) . '" style="display:inline-block;background:#08173A;color:#ffffff;text-decoration:none;padding:12px 24px;border-radius:8px;font-weight:600;font-size:14px;">View WP Admin &rarr;</a></p>';

		return db_send_branded_email( $admin_email, $subject, $body );
	}
}

/* -----------------------------------------------------------
   A7. db_mail_send_offer_ack() — acknowledgment to offer submitter
   ----------------------------------------------------------- */

if ( ! function_exists( 'db_mail_send_offer_ack' ) ) {
	function db_mail_send_offer_ack( $to_email, $domain, $offer_amount = '' ) {
		$domain_safe = esc_html( $domain );
		$subject     = 'We received your offer — Domain Brothers';
		if ( function_exists( 'db_mail_send' ) ) {
			$r = db_mail_send( 'offer_received', $to_email, array( 'domain' => $domain, 'offer_amount' => $offer_amount ? '$' . ltrim( preg_replace( '/[^0-9.,]/', '', (string) $offer_amount ), '$' ) : '', 'offer_url' => '', 'email' => $to_email ), 'sales@domainbrothers.com' );
			if ( null !== $r ) {
				return $r;
			}
		}

		$body  = '<p style="font-size:20px;font-weight:700;color:#111827;margin:0 0 12px;">Offer received!</p>';
		$body .= '<p>We\'ve received your offer for <strong>' . $domain_safe . '</strong>. Our team personally reviews every offer within <strong>24 hours</strong>.</p>';

		if ( $offer_amount ) {
			$amt_display = '$' . ltrim( preg_replace( '/[^0-9.,]/', '', (string) $offer_amount ), '$' );
			$body .= '<div style="background:#f0f9f4;border-left:4px solid #137a3e;padding:12px 16px;border-radius:4px;margin:16px 0;font-size:15px;">';
			$body .= '<strong>Your offer:</strong> ' . esc_html( $amt_display );
			$body .= '</div>';
		}

		$body .= '<p>You\'ll hear back from us at <strong>' . esc_html( $to_email ) . '</strong> with a decision or counter-offer.</p>';
		$body .= '<p>Questions in the meantime? Contact us at <a href="mailto:sales@domainbrothers.com" style="color:#0a6ed1;">sales@domainbrothers.com</a>.</p>';
		$body .= '<p style="margin-top:20px;">&#8212; The Domain Brothers Team</p>';

		return db_send_branded_email( $to_email, $subject, $body, 'sales@domainbrothers.com' );
	}
}

/* -----------------------------------------------------------
   A8. CF7 filter — wrap outgoing CF7 emails in branded template
   ----------------------------------------------------------- */

add_filter( 'wpcf7_mail_components', function ( $components, $cf7 ) {
	// Only wrap offer and contact forms.
	$title = ( is_object( $cf7 ) && method_exists( $cf7, 'title' ) ) ? strtolower( (string) $cf7->title() ) : '';
	if ( false === strpos( $title, 'offer' ) && false === strpos( $title, 'contact' ) ) {
		return $components;
	}

	// Prevent double-wrapping.
	if ( ! empty( $components['body'] ) && false !== strpos( (string) $components['body'], 'db-email-wrapper' ) ) {
		return $components;
	}

	if ( ! empty( $components['body'] ) ) {
		$from_name  = defined( 'DB_SG_NAME' ) ? DB_SG_NAME : 'Domain Brothers';
		$from_email = defined( 'DB_SG_FROM' ) ? DB_SG_FROM : 'sales@domainbrothers.com';
		$subj       = ! empty( $components['subject'] ) ? (string) $components['subject'] : 'Message — Domain Brothers';
		$raw_body   = (string) $components['body'];

		// The body is plain text or the form's own HTML template. Either way it is turned
		// into tidy text (or the offer template) and escaped: visitor text never becomes
		// live markup, and a form's HTML document is never shown as source code.
		if ( function_exists( 'db_mail_cf7_body' ) ) {
			$posted = class_exists( 'WPCF7_Submission' ) && WPCF7_Submission::get_instance() ? WPCF7_Submission::get_instance()->get_posted_data() : null;
			$r      = db_mail_cf7_body( $raw_body, function_exists( 'db_is_offer_form' ) && db_is_offer_form( $cf7 ), $posted );
			$GLOBALS['db_mail_pre'] = $r['pre'];
			$components['body'] = db_mail_wrap( $subj, $r['inner'], $from_name, $from_email );
		} else {
			$body_html = '<p>' . nl2br( esc_html( $raw_body ) ) . '</p>';
			$components['body'] = db_mail_wrap( $subj, $body_html, $from_name, $from_email );
		}
	}

	// Ensure HTML content-type header.
	$existing_headers = ! empty( $components['additional_headers'] ) ? (string) $components['additional_headers'] : '';
	if ( false === stripos( $existing_headers, 'content-type' ) ) {
		$components['additional_headers'] = trim( $existing_headers . "\nContent-Type: text/html; charset=UTF-8" );
	}

	return $components;
}, 10, 2 );


/* ===========================================================
   PART B — THANK-YOU PAGE
   =========================================================== */

/* -----------------------------------------------------------
   B0. Who may claim what on /thank-you/
   ----------------------------------------------------------- */

if ( ! function_exists( 'db_ty_sig' ) ) {
	/**
	 * Signature for a checkout return URL. The thank-you page used to build
	 * "You're the new owner of X — your payment of $Y has been confirmed"
	 * from ?d= and ?amt= alone, so anyone could mint a convincing fake
	 * payment confirmation on this domain (e.g. ?type=full&d=google.com&amt=250000).
	 */
	function db_ty_sig( $type, $domain, $amount, $months = 0 ) {
		// The term length is signed too (plans only), so it cannot be edited in the URL.
		$m = (int) $months > 0 ? '|m' . (int) $months : '';
		return hash_hmac( 'sha256', 'ty|' . $type . '|' . strtolower( (string) $domain ) . '|' . (string) $amount . $m, wp_salt( 'auth' ) );
	}
}

if ( ! function_exists( 'db_ty_known_domain' ) ) {
	/** The listing's own title if $domain is a published domain, else ''. */
	function db_ty_known_domain( $domain ) {
		$domain = trim( (string) $domain );
		if ( '' === $domain || strlen( $domain ) > 100 ) {
			return '';
		}
		$q = new WP_Query( array( 'post_type' => 'domain', 'post_status' => 'publish', 'title' => $domain, 'posts_per_page' => 1, 'no_found_rows' => true, 'fields' => 'all' ) );
		$p = $q->posts ? $q->posts[0] : null;
		return ( $p && 0 === strcasecmp( $p->post_title, $domain ) ) ? strtolower( $p->post_title ) : '';
	}
}

if ( ! function_exists( 'db_ty_resolve' ) ) {
	/**
	 * Decides what the page may say. Payment confirmations (full/plan) need
	 * the signature added by the checkout's return URL; without it the page
	 * shows a neutral thank-you with no domain or amount. Offer confirmations
	 * only name a domain that is a real listing.
	 *
	 * @return array{0:string,1:string,2:string} type, domain, amount
	 */
	function db_ty_resolve( $type, $domain, $amount, $sig, $months = 0 ) {
		if ( in_array( $type, array( 'full', 'plan' ), true ) ) {
			if ( '' === (string) $sig || ! hash_equals( db_ty_sig( $type, $domain, $amount, $months ), (string) $sig ) ) {
				return array( 'generic', '', '' );
			}
			return array( $type, $domain, $amount );
		}
		return array( 'offer', db_ty_known_domain( $domain ), '' );
	}
}

if ( ! function_exists( 'db_ty_payment_status_of' ) ) {
	/**
	 * Pure: what the thank-you page may say for a PaymentIntent Stripe returned.
	 *
	 * @param array|null $pi     Decoded PaymentIntent, or null when Stripe could not be reached.
	 * @param string     $domain The name the signed link is for.
	 * @return string succeeded | processing | failed | unknown
	 */
	function db_ty_payment_status_of( $pi, $domain ) {
		if ( null === $pi ) {
			return 'unknown';
		}
		if ( ! is_array( $pi ) || empty( $pi['id'] ) || 0 !== strcasecmp( (string) ( $pi['metadata']['domain'] ?? '' ), (string) $domain ) ) {
			return 'failed'; // not a payment for this name
		}
		$st = (string) ( $pi['status'] ?? '' );
		if ( 'succeeded' === $st ) {
			return 'succeeded';
		}
		return 'processing' === $st ? 'processing' : 'failed';
	}
}

if ( ! function_exists( 'db_ty_payment_status' ) ) {
	/** Looks the PaymentIntent up in Stripe (once per request) and classifies it. */
	function db_ty_payment_status( $pi_id, $domain ) {
		static $memo = array();
		if ( ! preg_match( '/^pi_[A-Za-z0-9]{8,64}$/', (string) $pi_id ) || ! function_exists( 'db_stripe_keys' ) ) {
			return 'missing';
		}
		if ( isset( $memo[ $pi_id ] ) ) {
			return $memo[ $pi_id ];
		}
		$keys = db_stripe_keys();
		if ( empty( $keys['sec'] ) ) {
			return $memo[ $pi_id ] = 'unknown';
		}
		$r  = wp_remote_get( 'https://api.stripe.com/v1/payment_intents/' . rawurlencode( $pi_id ), array(
			'headers' => array( 'Authorization' => 'Bearer ' . $keys['sec'] ),
			'timeout' => 10,
		) );
		$code = is_wp_error( $r ) ? 0 : (int) wp_remote_retrieve_response_code( $r );
		$pi   = null;
		if ( 200 === $code ) {
			$pi = (array) json_decode( (string) wp_remote_retrieve_body( $r ), true );
		} elseif ( $code >= 400 && $code < 500 ) {
			$pi = array(); // unknown id: not a payment
		}
		return $memo[ $pi_id ] = db_ty_payment_status_of( $pi, $domain );
	}
}

if ( ! function_exists( 'db_ty_render' ) ) {
	/**
	 * Thank-you content for a resolved link. A signed link proves which name and amount the
	 * checkout was for, not that it was paid (the link is in the checkout page before payment,
	 * and Klarna, Affirm or Cash App return here after a failed payment too), so full and plan
	 * confirmations ask Stripe first (bug register batch 2, CK-1).
	 */
	function db_ty_render( $type, $domain, $amount, $months = 0 ) {
		if ( in_array( $type, array( 'full', 'plan' ), true ) ) {
			$pi     = isset( $_GET['payment_intent'] ) && is_string( $_GET['payment_intent'] ) ? sanitize_text_field( wp_unslash( $_GET['payment_intent'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
			$status = db_ty_payment_status( $pi, $domain );
			if ( 'processing' === $status || 'unknown' === $status ) {
				return db_ty_notice_html( 'processing', $domain );
			}
			if ( 'succeeded' !== $status ) {
				return db_ty_notice_html( 'missing' === $status ? 'missing' : 'failed', $domain );
			}
		}
		return db_ty_html( $type, $domain, $amount, $months );
	}
}

if ( ! function_exists( 'db_ty_notice_html' ) ) {
	/** Thank-you page text when a payment is not (yet) confirmed. */
	function db_ty_notice_html( $kind, $domain ) {
		$post = $domain ? get_page_by_title( $domain, OBJECT, 'domain' ) : null;
		$back = $post ? get_permalink( $post ) : home_url( '/all-domains/' );
		$name = $domain ? esc_html( $domain ) : 'this domain';
		if ( 'processing' === $kind ) {
			$h = '<h1>We are confirming your payment</h1><p>Your payment for ' . $name . ' is still being processed by the payment provider. We email you as soon as it is confirmed, usually within a few minutes. You do not need to pay again.</p>';
		} elseif ( 'failed' === $kind ) {
			$h = '<h1>Your payment did not go through</h1><p>The payment for ' . $name . ' was not completed and you have not been charged for it. You can try again with another payment method.</p><p><a class="db-ty-btn" href="' . esc_url( $back ) . '">Back to ' . $name . '</a></p>';
		} else {
			$h = '<h1>Thank you</h1><p>If you have just paid, your confirmation email is on its way. Questions? Email <a href="mailto:sales@domainbrothers.com">sales@domainbrothers.com</a>.</p><p><a class="db-ty-btn" href="' . esc_url( $back ) . '">Back to ' . $name . '</a></p>';
		}
		return '<section class="db-ty db-ty--notice" style="max-width:720px;margin:40px auto;padding:0 15px">' . $h . '</section>';
	}
}

/* -----------------------------------------------------------
   B1. the_content filter — inject thank-you content on /thank-you/
   ----------------------------------------------------------- */

add_filter( 'the_content', function ( $content ) {
	static $done = false;
	if ( $done || is_admin() || ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}
	if ( ! is_page( array( 'thank-you', 'thankyou' ) ) ) {
		return $content;
	}
	if ( has_shortcode( $content, 'db_thankyou' ) ) {
		return $content; // Manual [db_thankyou] placement takes precedence — don't double-render.
	}

	$type = isset( $_GET['type'] ) ? sanitize_key( wp_unslash( $_GET['type'] ) ) : 'full';
	if ( ! in_array( $type, array( 'full', 'plan', 'offer' ), true ) ) {
		$type = 'full';
	}

	// Params are 'd'/'amt' — NOT 'domain' (hijacked by the domain CPT's
	// public query var, which pulls the request away from this page) and
	// NOT base64 (producers send plain urlencoded text; decode guessing
	// garbled any value that happened to look like valid base64).
	$domain = ! empty( $_GET['d'] ) ? sanitize_text_field( wp_unslash( $_GET['d'] ) ) : '';
	$amount = ! empty( $_GET['amt'] ) ? sanitize_text_field( wp_unslash( $_GET['amt'] ) ) : '';
	$sig    = ! empty( $_GET['sig'] ) ? sanitize_text_field( wp_unslash( $_GET['sig'] ) ) : '';
	$months = ! empty( $_GET['plan_months'] ) ? absint( $_GET['plan_months'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
	list( $type, $domain, $amount ) = db_ty_resolve( $type, $domain, $amount, $sig, $months );

	$done = true;
	return db_ty_render( $type, $domain, $amount, $months ) . $content;
}, 10 );

/* -----------------------------------------------------------
   B2. db_ty_html() — returns the full thank-you section HTML
   ----------------------------------------------------------- */

if ( ! function_exists( 'db_ty_html' ) ) {
	function db_ty_html( $type, $domain, $amount, $months = 0 ) {
		$domain_safe = $domain ? esc_html( $domain ) : '';
		$amount_safe = '';
		if ( $amount ) {
			$clean = preg_replace( '/[^0-9.]/', '', $amount );
			$amount_safe = $clean ? '$' . number_format( (float) $clean, floor( (float) $clean ) == (float) $clean ? 0 : 2 ) : esc_html( $amount );
		}

		// Green circle-check SVG — stroke draw animated via CSS (reduced-motion safe)
		$check_svg  = '<svg class="db-ty-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64" role="img" aria-label="Success">';
		$check_svg .= '<circle class="db-ty-icon-ring" cx="32" cy="32" r="29" fill="none" stroke="#137a3e" stroke-width="4"/>';
		$check_svg .= '<path class="db-ty-icon-tick" d="M20 33l9 9 16-18" stroke="#137a3e" stroke-width="4.5" stroke-linecap="round" stroke-linejoin="round" fill="none"/>';
		$check_svg .= '</svg>';

		// Service chips — reuse db_services_list() if available
		$services = function_exists( 'db_services_list' ) ? db_services_list() : array(
			'Website Design & Development' => '/website-design-development/',
			'Digital Marketing'            => '/digital-marketing-services/',
			'Software Development'         => '/custom-software-development-services/',
			'Mobile App Development'       => '/mobile-app-development-services/',
			'Hosting & Maintenance'        => '/web-hosting-maintenance-services/',
		);

		$chips = '<div class="db-ty-chips">';
		foreach ( $services as $label => $path ) {
			$chips .= '<a class="db-ty-chip" href="' . esc_url( home_url( $path ) ) . '">' . esc_html( $label ) . '</a>';
		}
		$chips .= '</div>';

		$html  = '<div class="db-ty-wrap">';
		$html .= '<div class="db-ty-card">';

		/* ---- type=full ---- */
		if ( 'full' === $type ) {
			$html .= $check_svg;
			$html .= '<h1 class="db-ty-headline">You\'re the new owner' . ( $domain_safe ? ' of <span class="db-ty-domain">' . $domain_safe . '</span>' : '' ) . '</h1>';
			$sub = $amount_safe
				? 'Your payment of <strong>' . esc_html( $amount_safe ) . '</strong> has been confirmed. Domain transfer begins within 1&ndash;2 business days.'
				: 'Your payment has been confirmed. Domain transfer begins within 1&ndash;2 business days.';
			$html .= '<p class="db-ty-sub">' . $sub . '</p>';

			$html .= '<h2 class="db-ty-timeline-title">What happens next</h2>';
			$html .= '<div class="db-ty-timeline" role="list">';
			$steps = array(
				array( 'n' => 1, 'label' => 'Payment confirmed',               'sub' => 'just now',                'done' => true ),
				array( 'n' => 2, 'label' => 'Transfer initiated',              'sub' => 'within 1&ndash;2 business days', 'done' => false ),
				array( 'n' => 3, 'label' => 'Authorization email sent to you', 'sub' => 'approve with one click',  'done' => false ),
				array( 'n' => 4, 'label' => 'Domain live in your account',     'sub' => '2&ndash;5 days',          'done' => false ),
			);
			foreach ( $steps as $step ) {
				$cls = 'db-ty-step' . ( $step['done'] ? ' db-ty-step--done' : '' );
				$html .= '<div class="' . esc_attr( $cls ) . '" role="listitem">';
				$html .= '<div class="db-ty-step-dot" aria-hidden="true">' . ( $step['done'] ? '&#10003;' : esc_html( (string) $step['n'] ) ) . '</div>';
				$html .= '<div class="db-ty-step-body"><strong>' . esc_html( $step['label'] ) . '</strong>';
				if ( $step['sub'] ) { $html .= '<span class="db-ty-step-sub">' . $step['sub'] . '</span>'; }
				$html .= '</div></div>';
			}
			$html .= '</div>'; // timeline

			$html .= '<a class="db-ty-cta" href="' . esc_url( home_url( '/' ) ) . '">Browse More Domains &rarr;</a>';
		}

		/* ---- unsigned link: no claims about any payment ---- */
		elseif ( 'generic' === $type ) {
			$html .= $check_svg;
			$html .= '<h1 class="db-ty-headline">Thank you</h1>';
			$html .= '<p class="db-ty-sub">If you have just completed a purchase, your confirmation and receipt are on their way to your email. Questions? <a href="' . esc_url( home_url( '/contact-us/' ) ) . '">Contact our team</a>.</p>';
			$html .= '<a class="db-ty-cta" href="' . esc_url( home_url( '/' ) ) . '">Browse More Domains &rarr;</a>';
		}

		/* ---- type=plan ---- */
		elseif ( 'plan' === $type ) {
			$html .= $check_svg;
			$html .= '<h1 class="db-ty-headline">Your payment plan is active' . ( $domain_safe ? ' &mdash; <span class="db-ty-domain">' . $domain_safe . '</span>' : '' ) . '</h1>';
			$sub = $domain_safe
				? 'Your first installment has been processed. <strong>' . $domain_safe . '</strong> transfers to you right after your final payment.'
				: 'Your first installment has been processed. The domain transfers to you right after your final payment.';
			$html .= '<p class="db-ty-sub">' . $sub . '</p>';

			$plan_rec = function_exists( 'db_plan_get' ) ? db_plan_get( $domain ) : array();
			$sched    = function_exists( 'db_plan_schedule' ) ? db_plan_schedule( $plan_rec ) : array();
			if ( $sched ) {
				$html .= '<h2 class="db-ty-sub" style="font-size:18px;margin:22px 0 6px;">Your payment schedule</h2>';
				$html .= db_plan_schedule_html( $sched );
			} elseif ( $months > 0 && function_exists( 'db_plan_preview_html' ) ) {
				// The webhook may not have written the plan yet: show the same dates it will.
				$html .= '<h2 class="db-ty-sub" style="font-size:18px;margin:22px 0 6px;">Your payment schedule</h2>';
				$html .= db_plan_preview_html( (float) str_replace( ',', '', (string) $amount ), $months );
			}
			if ( $sched || ( $months > 0 && function_exists( 'db_plan_preview_html' ) ) ) {
				$html .= '<p style="font-size:13px;">' . db_plan_terms_html() . '</p>';
			}
			$html .= '<div class="db-ty-infobox">';
			$html .= '<strong>&#128274; Your domain stays with us until the plan completes.</strong><br>';
			$html .= 'Remaining installments bill automatically each month &mdash; no action needed. We\'ll email you before each charge, and your domain is held securely until the plan completes.';
			$html .= '</div>';

			$html .= '<a class="db-ty-cta" href="' . esc_url( home_url( '/' ) ) . '">Browse More Domains &rarr;</a>';

			$html .= '<div class="db-ty-svc-links"><strong>Quick links:</strong>';
			foreach ( $services as $label => $path ) {
				$html .= ' <a href="' . esc_url( home_url( $path ) ) . '">' . esc_html( $label ) . '</a>';
			}
			$html .= '</div>';
		}

		/* ---- type=offer ---- */
		else {
			$html .= '<div class="db-ty-icon db-ty-icon--letter" aria-hidden="true">&#128235;</div>';
			$html .= '<h1 class="db-ty-headline">Offer received' . ( $domain_safe ? ' for <span class="db-ty-domain">' . $domain_safe . '</span>' : '' ) . '</h1>';
			$html .= '<p class="db-ty-sub">Thank you for your interest' . ( $domain_safe ? ' in <strong>' . $domain_safe . '</strong>' : '' ) . '. Our team personally reviews every offer within <strong>24 hours</strong>.</p>';

			$html .= '<h2 class="db-ty-timeline-title">What happens next</h2>';
			$html .= '<div class="db-ty-timeline" role="list">';
			$offer_steps = array(
				array( 'n' => 1, 'label' => 'We personally review your offer',   'sub' => 'within 24 hours' ),
				array( 'n' => 2, 'label' => 'You receive our response by email', 'sub' => 'a decision or counter-offer' ),
				array( 'n' => 3, 'label' => 'We negotiate &amp; close',          'sub' => 'step-by-step transfer' ),
			);
			foreach ( $offer_steps as $step ) {
				$html .= '<div class="db-ty-step" role="listitem">';
				$html .= '<div class="db-ty-step-dot" aria-hidden="true">' . esc_html( (string) $step['n'] ) . '</div>';
				$html .= '<div class="db-ty-step-body"><strong>' . $step['label'] . '</strong>';
				if ( $step['sub'] ) { $html .= '<span class="db-ty-step-sub">' . $step['sub'] . '</span>'; }
				$html .= '</div></div>';
			}
			$html .= '</div>'; // timeline

			$html .= '<a class="db-ty-cta" href="' . esc_url( home_url( '/' ) ) . '">Browse Other Domains &rarr;</a>';
		}

		$html .= '</div>'; // db-ty-card

		// Offers for the new owner (domain registration module, only while it is on).
		if ( in_array( $type, array( 'full', 'plan' ), true ) && '' !== $domain_safe ) {
			$html .= (string) apply_filters( 'db_ty_offers_html', '', $type, (string) $domain );
		}

		// "You might also like" service chips (shared)
		$html .= '<div class="db-ty-also">';
		$html .= '<p class="db-ty-also-label">You might also like</p>';
		$html .= $chips;
		$html .= '</div>';

		$html .= '</div>'; // db-ty-wrap

		$html .= db_ty_styles();

		return $html;
	}
}

/* -----------------------------------------------------------
   B3. db_ty_styles() — scoped CSS, theme-aware, mobile-responsive
   ----------------------------------------------------------- */

if ( ! function_exists( 'db_ty_styles' ) ) {
	function db_ty_styles() {
		ob_start();
		?>
<style id="db-ty-css">
/* ============================================================
   DB Thank-You Block — Scoped to .db-ty-*
   Theme-aware via CSS custom properties + prefers-color-scheme
   ============================================================ */

:root {
	--db-ty-bg:          #f4f6f9;
	--db-ty-card-bg:     #ffffff;
	--db-ty-border:      #e5e7eb;
	--db-ty-text:        #374151;
	--db-ty-heading:     #111827;
	--db-ty-muted:       #6b7280;
	--db-ty-green:       #137a3e;
	--db-ty-green-lt:    #e7f6ec;
	--db-ty-navy:        #08173A;
	--db-ty-blue:        #0a6ed1;
	--db-ty-blue-lt:     #e8f0fb;
	--db-ty-info-bg:     #eff6ff;
	--db-ty-info-border: #bfdbfe;
	--db-ty-step-line:   #d1d5db;
	--db-ty-chip-bg:     #f3f4f6;
	--db-ty-chip-text:   #374151;
	--db-ty-chip-hover:  #dbeafe;
	--db-ty-grad-a:      #eaf2fc;
	--db-ty-grad-b:      #f7f9fc;
}
@media (prefers-color-scheme: dark) {
	:root {
		--db-ty-bg:          #111827;
		--db-ty-card-bg:     #1f2937;
		--db-ty-border:      #374151;
		--db-ty-text:        #d1d5db;
		--db-ty-heading:     #f9fafb;
		--db-ty-muted:       #9ca3af;
		--db-ty-green-lt:    #052e16;
		--db-ty-info-bg:     #1e3a5f;
		--db-ty-info-border: #3b82f6;
		--db-ty-step-line:   #4b5563;
		--db-ty-chip-bg:     #374151;
		--db-ty-chip-text:   #d1d5db;
		--db-ty-chip-hover:  #1e3a5f;
		--db-ty-grad-a:      #0d1f3c;
		--db-ty-grad-b:      #111827;
	}
}
:root[data-theme="dark"]  { --db-ty-bg:#111827; --db-ty-card-bg:#1f2937; --db-ty-border:#374151; --db-ty-text:#d1d5db; --db-ty-heading:#f9fafb; --db-ty-muted:#9ca3af; --db-ty-green-lt:#052e16; --db-ty-info-bg:#1e3a5f; --db-ty-info-border:#3b82f6; --db-ty-step-line:#4b5563; --db-ty-chip-bg:#374151; --db-ty-chip-text:#d1d5db; --db-ty-chip-hover:#1e3a5f; --db-ty-grad-a:#0d1f3c; --db-ty-grad-b:#111827; }
:root[data-theme="light"] { --db-ty-bg:#f4f6f9; --db-ty-card-bg:#ffffff; --db-ty-border:#e5e7eb; --db-ty-text:#374151; --db-ty-heading:#111827; --db-ty-muted:#6b7280; --db-ty-green-lt:#e7f6ec; --db-ty-info-bg:#eff6ff; --db-ty-info-border:#bfdbfe; --db-ty-step-line:#d1d5db; --db-ty-chip-bg:#f3f4f6; --db-ty-chip-text:#374151; --db-ty-chip-hover:#dbeafe; --db-ty-grad-a:#eaf2fc; --db-ty-grad-b:#f7f9fc; }

.db-ty-wrap {
	max-width: 720px;
	margin: 0 auto 48px;
	padding: clamp(28px, 6vw, 56px) clamp(16px, 4vw, 32px);
	background: linear-gradient(180deg, var(--db-ty-grad-a) 0%, var(--db-ty-grad-b) 100%);
	border-radius: 24px;
	font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
}

/* ---- Card ---- */
.db-ty-card {
	background: var(--db-ty-card-bg);
	border: 1px solid var(--db-ty-border);
	border-radius: 18px;
	padding: clamp(28px, 6vw, 52px);
	box-shadow: 0 4px 28px rgba(0,0,0,0.07);
	margin-bottom: 20px;
	text-align: center;
}

/* ---- Icon (animated stroke draw; static when reduced motion) ---- */
.db-ty-icon {
	width: clamp(72px, 12vw, 92px);
	height: auto;
	margin: 0 auto 22px;
	display: block;
}
@media (prefers-reduced-motion: no-preference) {
	.db-ty-icon-ring {
		stroke-dasharray: 183;
		stroke-dashoffset: 183;
		animation: db-ty-draw 0.6s ease-out forwards;
	}
	.db-ty-icon-tick {
		stroke-dasharray: 38;
		stroke-dashoffset: 38;
		animation: db-ty-draw 0.35s ease-out 0.55s forwards;
	}
}
@keyframes db-ty-draw {
	to { stroke-dashoffset: 0; }
}
.db-ty-icon--letter {
	font-size: 62px;
	line-height: 1;
	width: auto;
	height: auto;
}

/* ---- Headline ---- */
.db-ty-headline {
	font-size: clamp(21px, 4vw, 31px);
	font-weight: 700;
	color: var(--db-ty-heading);
	line-height: 1.22;
	letter-spacing: -0.025em;
	margin: 0 0 14px;
}
.db-ty-domain { color: var(--db-ty-blue); }

/* ---- Sub ---- */
.db-ty-sub {
	font-size: clamp(15px, 2.5vw, 17px);
	line-height: 1.65;
	color: var(--db-ty-text);
	margin: 0 auto 28px;
	max-width: 500px;
}

/* ---- Timeline ---- */
.db-ty-timeline-title {
	font-size: 12px;
	font-weight: 700;
	text-transform: uppercase;
	letter-spacing: 0.09em;
	color: var(--db-ty-muted);
	text-align: left;
	max-width: 420px;
	margin: 0 auto 10px;
}
.db-ty-timeline {
	text-align: left;
	max-width: 420px;
	margin: 0 auto 28px;
	position: relative;
}
.db-ty-timeline::before {
	content: "";
	position: absolute;
	left: 16px;
	top: 26px;
	bottom: 26px;
	width: 2px;
	background: var(--db-ty-step-line);
	border-radius: 2px;
}
.db-ty-step {
	display: flex;
	align-items: flex-start;
	gap: 16px;
	padding: 9px 0;
	position: relative;
}
.db-ty-step-dot {
	width: 34px;
	height: 34px;
	flex-shrink: 0;
	background: var(--db-ty-navy);
	color: #ffffff;
	border-radius: 50%;
	display: flex;
	align-items: center;
	justify-content: center;
	font-size: 14px;
	font-weight: 700;
	position: relative;
	z-index: 1;
	box-shadow: 0 0 0 4px var(--db-ty-card-bg);
}
.db-ty-step--done .db-ty-step-dot {
	background: var(--db-ty-blue);
}
.db-ty-step--done .db-ty-step-body strong {
	color: var(--db-ty-blue);
}
.db-ty-step-body {
	display: flex;
	flex-direction: column;
	gap: 2px;
	padding-top: 6px;
	font-size: 15px;
	color: var(--db-ty-heading);
}
.db-ty-step-sub {
	font-size: 12px;
	color: var(--db-ty-muted);
	font-weight: 400;
}

/* ---- Info box (plan type) ---- */
.db-ty-infobox {
	background: var(--db-ty-info-bg);
	border: 1px solid var(--db-ty-info-border);
	border-radius: 10px;
	padding: 14px 18px;
	font-size: 14px;
	line-height: 1.6;
	color: var(--db-ty-text);
	text-align: left;
	max-width: 460px;
	margin: 0 auto 24px;
}

/* ---- CTA ---- */
.db-ty-cta {
	display: inline-block;
	background: var(--db-ty-navy);
	color: #ffffff !important;
	text-decoration: none !important;
	padding: 14px 30px;
	border-radius: 999px;
	font-size: 15px;
	font-weight: 600;
	letter-spacing: -0.01em;
	transition: opacity 0.15s ease, transform 0.15s ease;
	margin-top: 6px;
}
.db-ty-cta:hover { opacity: 0.88; transform: translateY(-1px); }

/* ---- Service links (plan type) ---- */
.db-ty-svc-links {
	font-size: 13px;
	color: var(--db-ty-muted);
	margin-top: 18px;
	line-height: 2;
}
.db-ty-svc-links a { color: var(--db-ty-blue); text-decoration: none; }
.db-ty-svc-links a:hover { text-decoration: underline; }

/* ---- Also-like section ---- */
.db-ty-also {
	background: var(--db-ty-card-bg);
	border: 1px solid var(--db-ty-border);
	border-radius: 14px;
	padding: 22px 24px;
}
.db-ty-also-label {
	font-size: 11px;
	font-weight: 700;
	text-transform: uppercase;
	letter-spacing: 0.09em;
	color: var(--db-ty-muted);
	margin: 0 0 12px;
}
.db-ty-chips { display: flex; flex-wrap: wrap; gap: 8px; }
.db-ty-chip {
	display: inline-block;
	background: var(--db-ty-chip-bg);
	color: var(--db-ty-chip-text) !important;
	text-decoration: none !important;
	font-size: 13px;
	font-weight: 500;
	padding: 6px 14px;
	border-radius: 999px;
	border: 1px solid var(--db-ty-border);
	white-space: nowrap;
	transition: background 0.15s, color 0.15s, border-color 0.15s;
}
.db-ty-chip:hover {
	background: var(--db-ty-chip-hover);
	color: var(--db-ty-blue) !important;
	border-color: var(--db-ty-blue);
}

/* ---- Responsive ---- */
@media (max-width: 480px) {
	.db-ty-card { padding: 24px 16px; }
	.db-ty-timeline, .db-ty-timeline-title { max-width: 100%; }
	.db-ty-chips { gap: 6px; }
	.db-ty-chip { font-size: 12px; padding: 5px 11px; }
	.db-ty-icon { width: 58px; }
}
@media (prefers-reduced-motion: reduce) {
	.db-ty-cta, .db-ty-chip, .db-ty-step-dot { transition: none !important; }
	.db-ty-cta:hover { transform: none; }
}
</style>
		<?php
		return ob_get_clean();
	}
}

/* The theme's thank-you page template ignores the_content(), so the filter
   above never runs there. Render the confirmation from our own template. */
add_filter( 'template_include', function ( $template ) {
	$file = __DIR__ . '/db-thankyou-template.php';
	if ( is_page( array( 'thank-you', 'thankyou' ) ) && is_readable( $file ) ) {
		return $file;
	}
	return $template;
}, 99 );

/* -----------------------------------------------------------
   B4. [db_thankyou] shortcode — manual placement fallback
   ----------------------------------------------------------- */

add_shortcode( 'db_thankyou', function ( $atts ) {
	$atts = shortcode_atts(
		array( 'type' => '', 'domain' => '', 'amount' => '' ),
		$atts,
		'db_thankyou'
	);

	$type = $atts['type'] ? sanitize_key( $atts['type'] ) : ( isset( $_GET['type'] ) ? sanitize_key( wp_unslash( $_GET['type'] ) ) : 'full' );
	if ( ! in_array( $type, array( 'full', 'plan', 'offer' ), true ) ) {
		$type = 'full';
	}

	// Same param names + plain-text handling as the the_content filter
	// above: 'd'/'amt', never 'domain' (CPT query-var collision) and never
	// base64-decoded (producers send plain urlencoded text).
	$domain = $atts['domain'];
	if ( ! $domain && ! empty( $_GET['d'] ) ) {
		$domain = wp_unslash( $_GET['d'] );
	}
	$domain = sanitize_text_field( $domain );

	$amount = $atts['amount'];
	if ( ! $amount && ! empty( $_GET['amt'] ) ) {
		$amount = wp_unslash( $_GET['amt'] );
	}
	$amount = sanitize_text_field( $amount );

	// Values from the shortcode itself were written by an editor; values that
	// came from the URL go through the same checks as the_content path.
	$months = ! empty( $_GET['plan_months'] ) ? absint( $_GET['plan_months'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
	if ( ! $atts['domain'] && ! $atts['amount'] ) {
		$sig = ! empty( $_GET['sig'] ) ? sanitize_text_field( wp_unslash( $_GET['sig'] ) ) : '';
		list( $type, $domain, $amount ) = db_ty_resolve( $type, $domain, $amount, $sig, $months );
		return db_ty_render( $type, $domain, $amount, $months );
	}

	return db_ty_html( $type, $domain, $amount, $months );
} );

/* -----------------------------------------------------------
   B5. Offer-form confirmation email (sent by the offer flow in
       db-custom-blocks.php on wpcf7_mail_sent)
   ----------------------------------------------------------- */

if ( ! function_exists( 'db_offer_email_with_link' ) ) {
	/**
	 * Adds a "follow your offer" line to the confirmation email. Only a link on
	 * this site is ever added, so the email cannot be made to carry a foreign URL.
	 */
	function db_offer_email_with_link( $mail, $link ) {
		if ( ! is_array( $mail ) || '' === (string) $link ) {
			return $mail;
		}
		$home = wp_parse_url( home_url( '/' ) );
		$url  = wp_parse_url( $link );
		if ( empty( $url['host'] ) || empty( $home['host'] ) || 0 !== strcasecmp( $url['host'], $home['host'] ) || ! in_array( $url['scheme'] ?? '', array( 'https', 'http' ), true ) ) {
			return $mail;
		}
		$line = '<p>You can follow your offer, reply to our price or make a new offer any time on <a href="' . esc_url( $link ) . '">your private offer page</a>. Keep that link to yourself.</p>';
		$mail['body'] = str_replace( '<p>If you have any questions in the meantime', $line . '<p>If you have any questions in the meantime', $mail['body'] );
		return $mail;
	}
}

if ( ! function_exists( 'db_offer_confirmation_email' ) ) {
	/**
	 * The confirmation goes to whatever address was typed into the public
	 * offer form, so it could be used to send our branded mail to strangers
	 * with attacker text in it (phishing from sales@…). Limits: once per
	 * recipient per 30 minutes and 3 per visitor IP per hour; and only values
	 * we can vouch for are echoed — a real listing name, a plain number, and
	 * a first name with no links in it.
	 *
	 * @return array{to:string,subject:string,body:string}|null Null = don't send.
	 */
	function db_offer_confirmation_email( $email, $name, $domain, $amount, $ip ) {
		if ( ! is_email( $email ) ) {
			return null;
		}
		$rate_key = 'db_offer_conf_' . md5( strtolower( $email ) );
		if ( get_transient( $rate_key ) ) {
			return null;
		}
		$ip_key = 'db_offer_ip_' . md5( (string) $ip );
		$sent   = (int) get_transient( $ip_key );
		if ( $sent >= 3 ) {
			return null;
		}
		set_transient( $rate_key, 1, 30 * MINUTE_IN_SECONDS );
		set_transient( $ip_key, $sent + 1, HOUR_IN_SECONDS );

		$domain = db_ty_known_domain( $domain );
		$amount = preg_match( '/^\$?\s*[0-9][0-9,]*(\.[0-9]{1,2})?$/', trim( (string) $amount ) ) ? trim( (string) $amount ) : '';
		$name   = trim( (string) $name );
		if ( strlen( $name ) > 40 || preg_match( '#https?:|www\.|[/@<>]|\.[a-z]{2,}\b#i', $name ) ) {
			$name = '';
		}

		$greeting = $name ? 'Hi ' . $name . ',' : 'Hi,';
		$dom_line = $domain ? '<strong>' . esc_html( $domain ) . '</strong>' : 'the domain';
		$amt_line = $amount ? ' of <strong>' . esc_html( $amount ) . '</strong>' : '';

		$body  = '<p>' . esc_html( $greeting ) . '</p>';
		$body .= '<p>Thank you for your interest in ' . $dom_line . '. We have received your offer' . $amt_line . ' and our team is reviewing it now.</p>';
		$body .= '<p>You can expect a personal reply from us shortly. If your offer is accepted, we will send secure checkout instructions to complete the purchase.</p>';
		$body .= '<p>If you have any questions in the meantime, simply reply to this email.</p>';
		$body .= '<p>&mdash; The Domain Brothers Team</p>';

		return array(
			'to'      => $email,
			'subject' => $domain ? 'We received your offer for ' . $domain : 'We received your offer',
			'body'    => $body,
			'domain'  => $domain,
			'amount'  => $amount,
		);
	}
}
