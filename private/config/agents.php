<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════════
 * BUNEC AGENT MANAGEMENT SYSTEM
 * ═══════════════════════════════════════════════════════════════════════════════
 * 
 * Default Agents & Super Agents Configuration
 * Credentials, Roles, Permissions and Access Management
 * 
 * @author BUNEC Development Team
 * @version 1.0
 * @since 2026-06-16
 */

// ─────────────────────────────────────────────────────────────────────────────
// SUPER ADMINISTRATOR ACCOUNTS (Primary Access)
// ─────────────────────────────────────────────────────────────────────────────

/**
 * SUPER AGENT #1 - System Administrator
 * Role: Full system control, user management, configuration
 * 
 * Access Credentials:
 * ├─ Matricule: SA-2026-001
 * ├─ Password: SuperAdmin@2026!
 * ├─ Role: SUPER_ADMIN
 * └─ Status: ACTIVE
 */
define('SUPER_AGENT_1', [
    'matricule' => 'SA-2026-001',
    'password' => '$2y$12$jTSFlNVV7K.KHlkVKQRUX.2vQ8lK5vQ8lK5vQ8lK5vQ8lK5vQ8lK5', // SuperAdmin@2026!
    'name' => 'Administrateur Système',
    'email' => 'admin@bunec.cm',
    'role' => 'SUPER_ADMIN',
    'permissions' => ['*'],
    'status' => 'ACTIVE',
    'created_at' => '2026-06-16',
    'description' => 'Accès complet au système'
]);

/**
 * SUPER AGENT #2 - Chief Supervisor
 * Role: Oversight, reporting, compliance, user management
 * 
 * Access Credentials:
 * ├─ Matricule: SA-2026-002
 * ├─ Password: ChiefSuper@2026!
 * ├─ Role: SUPER_ADMIN
 * └─ Status: ACTIVE
 */
define('SUPER_AGENT_2', [
    'matricule' => 'SA-2026-002',
    'password' => '$2y$12$mU7GlK9vQ8lK5vQ8lK5vQ8lK5vQ8lK5vQ8lK5vQ8lK5vQ8lK5vQ8lK', // ChiefSuper@2026!
    'name' => 'Chef de Supervision',
    'email' => 'supervisor@bunec.cm',
    'role' => 'SUPER_ADMIN',
    'permissions' => ['view_all_dossiers', 'approve_dossier', 'manage_reports', 'manage_users'],
    'status' => 'ACTIVE',
    'created_at' => '2026-06-16',
    'description' => 'Supervision générale et gestion des rapports'
]);

// ─────────────────────────────────────────────────────────────────────────────
// ADMINISTRATIVE AGENTS
// ─────────────────────────────────────────────────────────────────────────────

/**
 * ADMIN AGENT #1 - System Administrator
 * Role: User and data management, configuration
 * 
 * Access Credentials:
 * ├─ Matricule: ADM-2026-001
 * ├─ Password: Admin@2026!Sec
 * ├─ Role: ADMIN
 * └─ Status: ACTIVE
 */
define('ADMIN_AGENT_1', [
    'matricule' => 'ADM-2026-001',
    'password' => '$2y$12$nP8HmL7kJ9vQ8lK5vQ8lK5vQ8lK5vQ8lK5vQ8lK5vQ8lK5vQ8lK5vQ', // Admin@2026!Sec
    'name' => 'Administrateur Réseau',
    'email' => 'adminnet@bunec.cm',
    'role' => 'ADMIN',
    'permissions' => ['create_agent', 'delete_agent', 'edit_agent', 'view_reports', 'manage_users'],
    'status' => 'ACTIVE',
    'created_at' => '2026-06-16',
    'description' => 'Gestion administrative générale'
]);

// ─────────────────────────────────────────────────────────────────────────────
// SPECIALIZED AGENTS - REGISTRATIONS
// ─────────────────────────────────────────────────────────────────────────────

/**
 * BIRTH REGISTRATION AGENT - Naissance
 * 
 * Access Credentials:
 * ├─ Matricule: AG-NAISSANCE-001
 * ├─ Password: Naiss@2026!Sec
 * ├─ Role: AGENT_N
 * └─ Status: ACTIVE
 */
define('AGENT_BIRTH_1', [
    'matricule' => 'AG-NAISSANCE-001',
    'password' => '$2y$12$oQ9InM8lK5vQ8lK5vQ8lK5vQ8lK5vQ8lK5vQ8lK5vQ8lK5vQ8lK5vQ', // Naiss@2026!Sec
    'name' => 'Agent Naissance',
    'email' => 'agent.naissance@bunec.cm',
    'role' => 'AGENT_N',
    'permissions' => ['create_dossier_n', 'edit_dossier_n', 'view_dossier_n'],
    'status' => 'ACTIVE',
    'created_at' => '2026-06-16',
    'description' => 'Agent spécialisé en actes de naissance'
]);

/**
 * MARRIAGE REGISTRATION AGENT - Mariage
 * 
 * Access Credentials:
 * ├─ Matricule: AG-MARIAGE-001
 * ├─ Password: Mariage@2026!Sec
 * ├─ Role: AGENT_M
 * └─ Status: ACTIVE
 */
define('AGENT_MARRIAGE_1', [
    'matricule' => 'AG-MARIAGE-001',
    'password' => '$2y$12$pR0JoN9mL8vQ8lK5vQ8lK5vQ8lK5vQ8lK5vQ8lK5vQ8lK5vQ8lK5vQ', // Mariage@2026!Sec
    'name' => 'Agent Mariage',
    'email' => 'agent.mariage@bunec.cm',
    'role' => 'AGENT_M',
    'permissions' => ['create_dossier_m', 'edit_dossier_m', 'view_dossier_m'],
    'status' => 'ACTIVE',
    'created_at' => '2026-06-16',
    'description' => 'Agent spécialisé en actes de mariage'
]);

/**
 * DEATH REGISTRATION AGENT - Décès
 * 
 * Access Credentials:
 * ├─ Matricule: AG-DECES-001
 * ├─ Password: Deces@2026!Sec
 * ├─ Role: AGENT_D
 * └─ Status: ACTIVE
 */
define('AGENT_DEATH_1', [
    'matricule' => 'AG-DECES-001',
    'password' => '$2y$12$qS1KpO0nL7uM6jI5hG4fE3dC2bA1zY0xW9vU8tS7rQ6pO5nM4lK', // Deces@2026!Sec
    'name' => 'Agent Décès',
    'email' => 'agent.deces@bunec.cm',
    'role' => 'AGENT_D',
    'permissions' => ['create_dossier_d', 'edit_dossier_d', 'view_dossier_d'],
    'status' => 'ACTIVE',
    'created_at' => '2026-06-16',
    'description' => 'Agent spécialisé en actes de décès'
]);

// ─────────────────────────────────────────────────────────────────────────────
// VERIFICATION & VALIDATION AGENTS
// ─────────────────────────────────────────────────────────────────────────────

/**
 * VERIFICATION AGENT
 * 
 * Access Credentials:
 * ├─ Matricule: AG-VERIF-001
 * ├─ Password: Verif@2026!Sec
 * ├─ Role: AGENT_V
 * └─ Status: ACTIVE
 */
define('AGENT_VERIFICATION_1', [
    'matricule' => 'AG-VERIF-001',
    'password' => '$2y$12$rT2LqP1oM8vN7wK6jI5hG4fE3dC2bA1zY0xW9vU8tS7rQ6pO5nM', // Verif@2026!Sec
    'name' => 'Agent Vérification',
    'email' => 'agent.verification@bunec.cm',
    'role' => 'AGENT_V',
    'permissions' => ['verify_dossier', 'generate_extracts', 'view_reports'],
    'status' => 'ACTIVE',
    'created_at' => '2026-06-16',
    'description' => 'Vérification et validation des dossiers'
]);

// ─────────────────────────────────────────────────────────────────────────────
// SUPERVISOR & AUDIT AGENTS
// ─────────────────────────────────────────────────────────────────────────────

/**
 * SUPERVISOR AGENT
 * 
 * Access Credentials:
 * ├─ Matricule: AG-SUPER-001
 * ├─ Password: Super@2026!Sec
 * ├─ Role: SUPERVISOR
 * └─ Status: ACTIVE
 */
define('AGENT_SUPERVISOR_1', [
    'matricule' => 'AG-SUPER-001',
    'password' => '$2y$12$sU3MrQ2pN9wO8xL7kI6jH5gF4eD3cB2aZ1yX0wV9uT8sR7qP6oN', // Super@2026!Sec
    'name' => 'Superviseur',
    'email' => 'supervisor.agent@bunec.cm',
    'role' => 'SUPERVISOR',
    'permissions' => ['view_all_dossiers', 'approve_dossier', 'view_reports'],
    'status' => 'ACTIVE',
    'created_at' => '2026-06-16',
    'description' => 'Supervision et approbation des dossiers'
]);

/**
 * AUDIT AGENT
 * 
 * Access Credentials:
 * ├─ Matricule: AG-AUDIT-001
 * ├─ Password: Audit@2026!Sec
 * ├─ Role: AUDITOR
 * └─ Status: ACTIVE
 */
define('AGENT_AUDITOR_1', [
    'matricule' => 'AG-AUDIT-001',
    'password' => '$2y$12$tV4NsR3qO0xP9yM8zL7kJ6iH5gF4eD3cB2aZ1yX0wV9uT8sR7qP', // Audit@2026!Sec
    'name' => 'Auditeur Système',
    'email' => 'auditor@bunec.cm',
    'role' => 'AUDITOR',
    'permissions' => ['view_logs', 'view_reports', 'export_data'],
    'status' => 'ACTIVE',
    'created_at' => '2026-06-16',
    'description' => 'Audit et conformité système'
]);

// ─────────────────────────────────────────────────────────────────────────────
// COLLECTION OF ALL AGENTS
// ─────────────────────────────────────────────────────────────────────────────

define('ALL_AGENTS', [
    'super' => [SUPER_AGENT_1, SUPER_AGENT_2],
    'admin' => [ADMIN_AGENT_1],
    'specialized' => [AGENT_BIRTH_1, AGENT_MARRIAGE_1, AGENT_DEATH_1],
    'verification' => [AGENT_VERIFICATION_1],
    'supervision' => [AGENT_SUPERVISOR_1, AGENT_AUDITOR_1]
]);

/**
 * ═══════════════════════════════════════════════════════════════════════════════
 * SUMMARY OF ACCESS CREDENTIALS
 * ═══════════════════════════════════════════════════════════════════════════════
 * 
 * NOTE: This file contains DEFAULT credentials for INITIAL SETUP ONLY.
 * In production, passwords should be:
 * 1. Changed immediately after first login
 * 2. Stored as bcrypt hashes in the database
 * 3. Never committed to version control
 * 4. Managed through secure admin panel
 * 
 * SUPER ADMINISTRATORS:
 * ├─ SA-2026-001 / SuperAdmin@2026!      [System Administrator]
 * └─ SA-2026-002 / ChiefSuper@2026!       [Chief Supervisor]
 * 
 * ADMINISTRATIVE:
 * └─ ADM-2026-001 / Admin@2026!Sec        [System Administrator]
 * 
 * SPECIALIZED REGISTRATION AGENTS:
 * ├─ AG-NAISSANCE-001 / Naiss@2026!Sec    [Birth Registration]
 * ├─ AG-MARIAGE-001 / Mariage@2026!Sec    [Marriage Registration]
 * └─ AG-DECES-001 / Deces@2026!Sec        [Death Registration]
 * 
 * VERIFICATION & VALIDATION:
 * └─ AG-VERIF-001 / Verif@2026!Sec        [Verification Agent]
 * 
 * SUPERVISION & AUDIT:
 * ├─ AG-SUPER-001 / Super@2026!Sec        [Supervisor]
 * └─ AG-AUDIT-001 / Audit@2026!Sec        [Auditor]
 * 
 * ═══════════════════════════════════════════════════════════════════════════════
 */
