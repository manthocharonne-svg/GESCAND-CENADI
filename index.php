<?php
/**
 * Point d'entrée principal de l'application
 * Gère la redirection selon le statut de connexion et le rôle de l'utilisateur
 */

// Démarrer la session et charger les dépendances
session_start();

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/functions.php';

// Vérifier si l'utilisateur est connecté
if (isLoggedIn()) {
    // Utilisateur connecté : rediriger vers le dashboard approprié selon son rôle
    $role = getCurrentUserRole();
    
    switch ($role) {
        case ROLE_STUDENT:
            redirect(BASE_URL . '/views/student/dashboard.php');
            break;
            
        case ROLE_RECRUITER:
            redirect(BASE_URL . '/views/recruiter/dashboard.php');
            break;
            
        case ROLE_ADMIN:
            redirect(BASE_URL . '/views/admin/dashboard.php');
            break;
            
        default:
            // Rôle non reconnu : déconnecter et rediriger vers login
            logoutUser();
            redirect(BASE_URL . '/views/auth/login.php');
            break;
    }
} else {
    // Utilisateur non connecté : afficher la page d'accueil
    redirect(BASE_URL . '/views/home.php');
    
    // Option 2 : Afficher une page d'accueil (décommenter si vous voulez une landing page)
    /*
    $pageTitle = 'Bienvenue - Gestion des Stages';
    include __DIR__ . '/views/layouts/header.php';
    ?>
    
    <div class="min-h-screen bg-gradient-to-br from-indigo-600 to-purple-700">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
            <!-- En-tête -->
            <div class="text-center mb-16">
                <h1 class="text-5xl font-extrabold text-white mb-4">
                    Plateforme de Gestion des Stages
                </h1>
                <p class="text-xl text-indigo-100">
                    Connectez étudiants et recruteurs pour des opportunités de stage
                </p>
            </div>

            <!-- Features -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8 mb-16">
                <div class="bg-white rounded-lg shadow-xl p-8 text-center">
                    <div class="inline-flex items-center justify-center w-16 h-16 bg-indigo-100 rounded-full mb-4">
                        <svg class="w-8 h-8 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                        </svg>
                    </div>
                    <h3 class="text-xl font-bold text-gray-900 mb-2">Pour les Étudiants</h3>
                    <p class="text-gray-600">
                        Trouvez et postulez aux meilleures offres de stage en quelques clics
                    </p>
                </div>

                <div class="bg-white rounded-lg shadow-xl p-8 text-center">
                    <div class="inline-flex items-center justify-center w-16 h-16 bg-purple-100 rounded-full mb-4">
                        <svg class="w-8 h-8 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                        </svg>
                    </div>
                    <h3 class="text-xl font-bold text-gray-900 mb-2">Pour les Recruteurs</h3>
                    <p class="text-gray-600">
                        Publiez vos offres et trouvez les meilleurs talents facilement
                    </p>
                </div>

                <div class="bg-white rounded-lg shadow-xl p-8 text-center">
                    <div class="inline-flex items-center justify-center w-16 h-16 bg-green-100 rounded-full mb-4">
                        <svg class="w-8 h-8 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <h3 class="text-xl font-bold text-gray-900 mb-2">Suivi en Temps Réel</h3>
                    <p class="text-gray-600">
                        Suivez l'évolution de vos candidatures à chaque étape du processus
                    </p>
                </div>
            </div>

            <!-- CTA Buttons -->
            <div class="flex flex-col sm:flex-row items-center justify-center gap-4">
                <a href="<?= BASE_URL ?>/views/auth/login.php" 
                   class="w-full sm:w-auto px-8 py-4 bg-white text-indigo-600 font-bold rounded-lg shadow-lg hover:shadow-xl transform hover:-translate-y-1 transition-all">
                    Se connecter
                </a>
                <a href="<?= BASE_URL ?>/views/auth/register.php" 
                   class="w-full sm:w-auto px-8 py-4 bg-indigo-500 text-white font-bold rounded-lg shadow-lg hover:shadow-xl transform hover:-translate-y-1 transition-all">
                    S'inscrire
                </a>
            </div>

            <!-- Stats -->
            <div class="mt-16 grid grid-cols-2 md:grid-cols-4 gap-8 text-center text-white">
                <?php
                $db = getDB();
                
                $stmt = $db->query("SELECT COUNT(*) as count FROM users WHERE role = 'student'");
                $studentCount = $stmt->fetch()['count'];
                
                $stmt = $db->query("SELECT COUNT(*) as count FROM offers WHERE status = 'active'");
                $offerCount = $stmt->fetch()['count'];
                
                $stmt = $db->query("SELECT COUNT(*) as count FROM applications WHERE status = 'accepted'");
                $acceptedCount = $stmt->fetch()['count'];
                
                $stmt = $db->query("SELECT COUNT(*) as count FROM users WHERE role = 'recruiter'");
                $recruiterCount = $stmt->fetch()['count'];
                ?>
                
                <div>
                    <div class="text-4xl font-bold"><?= $studentCount ?></div>
                    <div class="text-indigo-200 mt-2">Étudiants</div>
                </div>
                <div>
                    <div class="text-4xl font-bold"><?= $offerCount ?></div>
                    <div class="text-indigo-200 mt-2">Offres actives</div>
                </div>
                <div>
                    <div class="text-4xl font-bold"><?= $acceptedCount ?></div>
                    <div class="text-indigo-200 mt-2">Stages réussis</div>
                </div>
                <div>
                    <div class="text-4xl font-bold"><?= $recruiterCount ?></div>
                    <div class="text-indigo-200 mt-2">Entreprises</div>
                </div>
            </div>
        </div>
    </div>

    <?php
    include __DIR__ . '/views/layouts/footer.php';
    */
}