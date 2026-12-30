<?php

// Chronological, oldest first: append new release ids at the end (version noted beside each id for orientation; the file itself is the source of truth).
return collect([
    'foundation',                          // β.1
    'operations',                          // β.2
    'communication-hr',                    // β.3
    'admin-panel',                         // β.4
    'reservation-access-notify',           // β.5
    'stability-security-search',           // β.6
    'chat-notification-center',            // β.7
    'channels-launch',                     // β.8
    'release-request',                     // β.9
    'ticket-workspace-and-productivity',   // β.10
    'multi-tenant-branding',               // β.11
    'branding-fixes',                      // β.12
    'talent-pool-and-analytics',           // β.13
    'documents-feedback-and-calendar',     // β.14
    'taskboard-messaging-and-guides',      // β.15
    'occasions-and-consistency',           // β.16
    'multi-view-and-dynamic-resources',    // β.17
    'taskboard-and-reservation-hardening', // β.18
    'tasksheet-and-experience-polish',     // β.19
    'ai-assistant-and-dynamic-tenancy',    // β.20
    'bounded-content-search',              // β.21
    'reminder-and-workflow-polish',        // β.22
    'tickets-visibility-and-permissions',  // β.23
    'notify-service-and-load-reduction',   // β.24
    'ai-report-and-visual-refresh',        // β.25
    'launchpad-apps',                      // β.26
    'messaging-sibling-nav',               // β.27
    'agent-and-messaging',                 // β.28
    'panel-consistency-and-messaging',     // β.29
    'forms-and-approvals',                 // β.30
])->mapWithKeys(fn (string $id) => [$id => require __DIR__."/releases/{$id}.php"])->all();
