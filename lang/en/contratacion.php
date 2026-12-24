<?php

return [

    /*
    |--------------------------------------------------------------------------
    | INFORMACIÓN GENERAL
    |--------------------------------------------------------------------------
    */

    'title' => 'Checkout',

    'subtitle' => 'You are one step away from becoming part of Fuerte y Claro.',

    'description' => 'Enter your details to purchase the selected service.',

    /*
    |--------------------------------------------------------------------------
    | PASOS DE CONTRATACIÓN
    |--------------------------------------------------------------------------
    */

    'steps' => [

        'product' => 'Choose your service',

        'details' => 'Enter your details',

        'payment' => 'Complete your payment',

        'activation' => 'Access your account',

        'booking' => 'Book your sessions',

    ],

    /*
    |--------------------------------------------------------------------------
    | FORMULARIO
    |--------------------------------------------------------------------------
    */

    'form' => [

        'title' => 'Enter your details',

        'description' => 'We need a few details to register your purchase.',

        'personal_information' => 'Personal information',

        'preferences' => 'Preferences',

        'legal_information' => 'Terms and conditions',

        'required_fields' => 'Fields marked with an asterisk (*) are required.',

        'optional' => 'Optional',

        'existing_account' => 'Already have an account?',

        'login' => 'Sign in',

        'authenticated' => 'You are making this purchase through your student account.',

        'account_information' => 'You do not need to create an account before purchasing. Once your payment is confirmed, we will send you instructions to access Fuerte y Claro.',

    ],

    /*
    |--------------------------------------------------------------------------
    | CAMPOS DEL FORMULARIO
    |--------------------------------------------------------------------------
    */

    'fields' => [

        'name' => 'Full name',

        'email' => 'Email address',

        'phone' => 'Phone number',

        'country' => 'Country',

        'language' => 'Language',

        'timezone' => 'Time zone',

        'terms' => 'Terms and conditions',

        'privacy' => 'Privacy policy',

    ],

    /*
    |--------------------------------------------------------------------------
    | PLACEHOLDERS
    |--------------------------------------------------------------------------
    */

    'placeholders' => [

        'name' => 'Enter your full name',

        'email' => 'name@example.com',

        'phone' => 'Include your international dialing code',

        'country' => 'Select your country',

        'timezone' => 'Select your time zone',

    ],

    /*
    |--------------------------------------------------------------------------
    | TEXTOS DE AYUDA
    |--------------------------------------------------------------------------
    */

    'help' => [

        'email' => 'We will use this email address to send you information about your purchase and instructions to access your account.',

        'phone' => 'Include your country code if you choose to provide your phone number.',

        'country' => 'Select your country of residence.',

        'timezone' => 'This allows us to display session times in your local time zone.',

        'language' => 'The language in which you will receive service-related communications.',

        'account' => 'If you already have an account, you will be able to access your purchased services once your purchase is confirmed and your identity has been verified.',

    ],

    /*
    |--------------------------------------------------------------------------
    | INFORMACIÓN DEL PRODUCTO
    |--------------------------------------------------------------------------
    */

    'product' => [

        'selected' => 'Selected service',

        'group' => 'Group membership',

        'individual' => 'Individual lesson',

        'package' => 'Individual lesson package',

        'group_modality' => 'Group sessions',

        'individual_modality' => 'Individual lessons',

        'group_sessions' => '{1} :count group session|[2,*] :count group sessions',

        'individual_sessions' => '{1} :count individual lesson|[2,*] :count individual lessons',

        'sessions_included' => 'Sessions included',

        'monthly' => 'Per month',

        'annual' => 'Per year',

        'one_time' => 'One-time payment',

        'subscription' => 'Subscription',

        'automatic_renewal' => 'Automatic renewal',

        'no_automatic_renewal' => 'No automatic renewal',

        'monthly_renewal' => 'Your membership automatically renews every month until you cancel it.',

        'one_time_description' => 'You make a single payment for the selected service.',

        'booking_deadline' => '{1} :count day to book|[2,*] :count days to book',

        'group_deadline' => 'You have :days days from payment confirmation to choose an available group.',

        'individual_deadline' => 'You have :days days from payment confirmation to book your individual lessons.',

        'booking_information' => 'Sessions may take place after this deadline, provided they are booked within the allowed booking period.',

        'unavailable' => 'This service is currently unavailable for new purchases.',

    ],

    /*
    |--------------------------------------------------------------------------
    | RESUMEN DE LA ORDEN
    |--------------------------------------------------------------------------
    */

    'summary' => [

        'title' => 'Your order',

        'description' => 'Review your purchase details before continuing.',

        'order_number' => 'Order number',

        'product' => 'Service',

        'quantity' => 'Quantity',

        'unit_price' => 'Unit price',

        'subtotal' => 'Subtotal',

        'discount' => 'Discount',

        'total' => 'Total to pay',

        'currency' => 'Currency',

        'payment_type' => 'Payment type',

        'billing_interval' => 'Billing frequency',

        'booking_deadline' => 'Booking deadline',

        'buyer' => 'Customer details',

        'created_at' => 'Order date',

        'expires_at' => 'Order expiration',

        'paid_at' => 'Payment date',

        'status' => 'Status',

        'monthly_total' => 'Monthly total',

        'one_time_total' => 'One-time payment total',

        'currency_information' => 'All amounts are expressed in US dollars (USD).',

    ],

    /*
    |--------------------------------------------------------------------------
    | TÉRMINOS Y PRIVACIDAD
    |--------------------------------------------------------------------------
    */

    'legal' => [

        'accept_terms' => 'I accept the terms and conditions of the service.',

        'accept_privacy' => 'I accept the privacy policy.',

        'terms_link' => 'Read the terms and conditions',

        'privacy_link' => 'Read the privacy policy',

        'subscription_notice' => 'By confirming your subscription, you authorize recurring payments for the selected membership.',

        'one_time_notice' => 'This purchase requires a one-time payment and does not generate recurring charges.',

    ],

    /*
    |--------------------------------------------------------------------------
    | ACCIONES
    |--------------------------------------------------------------------------
    */

    'actions' => [
        'back_to_checkout' => 'Return to your order',


        'contract' => 'Purchase service',

        'subscribe' => 'Subscribe',

        'buy_class' => 'Book an individual lesson',

        'buy_package' => 'Purchase lesson package',

        'continue' => 'Continue',

        'continue_to_payment' => 'Continue to payment',

        'pay_with_paypal' => 'Pay with PayPal',

        'subscribe_with_paypal' => 'Subscribe with PayPal',

        'back' => 'Back',

        'back_to_catalog' => 'Back to services',

        'back_to_home' => 'Back to home',

        'cancel' => 'Cancel order',

        'retry' => 'Try again',

        'login' => 'Sign in',

        'dashboard' => 'Go to my account',

        'view_order' => 'View order',

        'contact' => 'Contact Fuerte y Claro',

        'processing' => 'Processing...',
        'resend_activation' => 'Request a new activation link',


        'confirm_payment' => 'Check payment',

        'check_subscription_payment' => 'Check payment',

        'refresh_order_status' => 'Refresh status',
    ],

    /*
    |--------------------------------------------------------------------------
    | ESTADOS DE LAS ÓRDENES
    |--------------------------------------------------------------------------
    */

    'status' => [

        'pendiente' => 'Awaiting payment',

        'procesando' => 'Processing payment',

        'pagada' => 'Paid',

        'cancelada' => 'Cancelled',

        'vencida' => 'Expired',

        'fallida' => 'Payment failed',

        'reembolsada' => 'Refunded',

        'reembolsada_parcialmente' => 'Partially refunded',

    ],

    /*
    |--------------------------------------------------------------------------
    | PAGO
    |--------------------------------------------------------------------------
    */

    'payment' => [
        'not_paid_title' => 'Payment not completed',
        'not_paid_description' => 'You can resume your purchase.',


        'title' => 'Complete your payment',

        'description' => 'Complete your payment through PayPal to confirm your purchase.',

        'secure' => 'Secure payment through PayPal',

        'secure_description' => 'Your payment details are processed directly by PayPal.',

        'pending_title' => 'Payment pending',

        'pending_description' => 'We have not yet received payment confirmation.',

        'processing_title' => 'Confirming your payment',

        'processing_description' => 'Please wait a moment. Do not make another payment.',

        'success_title' => 'Payment confirmed!',

        'success_description' => 'Thank you for your purchase.',

        'cancelled_title' => 'Payment interrupted',

        'cancelled_description' => 'The payment process was interrupted. You can check your order status before trying again.',

        'failed_title' => 'We could not confirm your payment',

        'failed_description' => 'We were unable to confirm this transaction. Please check its status before making another payment.',

        'expired_title' => 'Your order has expired',

        'expired_description' => 'This order no longer accepts new payments. You can return to the catalog to start a new purchase.',

        'unavailable' => 'The payment system is currently unavailable.',


        'approval_help' => 'If you have already approved the payment in PayPal, use this option to verify it.',
        'auto_refresh' => 'This page will update automatically.',

        'auto_refresh_timeout' => 'Confirmation is taking longer than expected. Check your payment before paying again.',

        'auto_refresh_waiting' => 'Confirming your payment...',
    ],

    /*
    |--------------------------------------------------------------------------
    | ACTIVACIÓN DE LA CUENTA
    |--------------------------------------------------------------------------
    */

    'activation' => [

        'title' => 'Welcome to Fuerte y Claro!',

        'description' => 'Your purchase has been confirmed.',

        'email_sent' => 'We have sent you an email with instructions to activate your account. Please also check your spam folder.',
        'resend_required' => 'You need to request a new account activation link. Your purchase has already been confirmed, and you do not need to pay again.',
        'check_email' => 'Check your inbox. If you cannot find our message, please check your spam folder.',

        'create_password' => 'Create your password to access your account.',

        'existing_account' => 'If you already have an account, follow the instructions sent to your email to access your purchased services.',

        'pending' => 'We are preparing your access to Fuerte y Claro.',

        'completed' => 'Your account is ready to access your purchased services.',

        'group_booking' => 'Sign in to your account to explore the available groups and choose the one that best fits your schedule.',

        'individual_booking' => 'Sign in to your account to check the schedule and book your individual lessons.',

        'booking_deadline' => 'Remember that you have :days days from payment confirmation to make your bookings.',

        'ownership_verification_required' => 'Your payment has been successfully confirmed. To link this purchase to your account, we need to verify account ownership. Please contact us to complete the process. No additional payment is required.',

'manual_review_required' => 'Your payment has been successfully confirmed, but your purchase requires administrative review. Please contact us to complete the process. No additional payment is required.',

    ],

    /*
    |--------------------------------------------------------------------------
    | MENSAJES GENERALES
    |--------------------------------------------------------------------------
    */

    'messages' => [

        'order_created' => 'Your order has been successfully registered.',

        'order_not_found' => 'We could not find the requested order.',

        'order_unavailable' => 'This order is unavailable.',

        'order_cancelled' => 'Your order has been cancelled.',

        'order_expired' => 'The payment deadline for this order has expired.',

        'order_already_paid' => 'This order already has a confirmed payment.',

        'order_cannot_be_paid' => 'This order is not eligible for a new payment.',

        'order_cannot_be_cancelled' => 'This order cannot be cancelled in its current state.',

        'product_unavailable' => 'The selected service is no longer available for new purchases.',

        'product_changed' => 'The commercial terms of this service have changed. Please review the updated information before continuing.',

        'unauthorized' => 'You are not authorized to access this order.',

        'error' => 'An error occurred while processing your request. Please try again.',

        'checkout_pending' => 'Online purchases will be available soon.',

        'legal_unavailable' => 'Purchases are unavailable until the terms of service have been published.',


        'paypal_unavailable' => 'We could not complete the PayPal request. Please check your order status before making another payment.',

        'paypal_confirmed' => 'Your payment has been confirmed.',

        'paypal_pending' => 'We have not yet received payment confirmation. Please check your order status before making another payment.',
    ],

    /*
    |--------------------------------------------------------------------------
    | VALIDACIONES
    |--------------------------------------------------------------------------
    */

    'validation' => [

        'name_required' => 'Please enter your full name.',

        'name_min' => 'Your name must contain at least 2 characters.',

        'name_max' => 'Your name cannot exceed 255 characters.',

        'email_required' => 'Please enter your email address.',

        'email_invalid' => 'Please enter a valid email address.',

        'email_max' => 'Your email address cannot exceed 255 characters.',

        'existing_email' => 'This email address is already registered. Please sign in to continue with your purchase. If you have not activated your account yet, request a new activation email.',

        'phone_invalid' => 'Please enter a valid phone number.',

        'phone_max' => 'Your phone number cannot exceed 30 characters.',

        'country_invalid' => 'Please select a valid country.',

        'timezone_invalid' => 'Please select a valid time zone.',

        'terms_required' => 'You must accept the terms and conditions to continue.',

        'privacy_required' => 'You must accept the privacy policy to continue.',

        'protected_field' => 'The request contains information that cannot be modified.',

        'product_not_found' => 'We could not find the selected service.',

        'product_unavailable' => 'The selected service is unavailable for new purchases.',

        'invalid_product' => 'The commercial configuration of this service is invalid.',

        'invalid_interval' => 'The billing frequency for this service is not supported.',

        'invalid_currency' => 'The currency for this service is not supported.',

    ],

];
