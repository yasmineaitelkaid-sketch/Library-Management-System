<?php

namespace App\Controller;

use App\Entity\Loan;
use App\Entity\Book;
use App\Entity\Member;
use App\Entity\User;
use App\Repository\LoanRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/loan')]
final class LoanController extends AbstractController
{
    #[Route('/', name: 'app_loan_index', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function index(LoanRepository $loanRepository): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        
        // Si l'utilisateur est admin, montrer tous les emprunts
        if ($this->isGranted('ROLE_ADMIN')) {
            $loans = $loanRepository->findAllOrderedByDate();
        } else {
            // Sinon, montrer seulement les emprunts de l'utilisateur
            $member = $user->getMember();
            
            if (!$member) {
                $this->addFlash('error', 'Vous devez être un membre pour voir vos emprunts.');
                return $this->redirectToRoute('app_home');
            }
            
            $loans = $loanRepository->findByMember($member);
        }
        
        return $this->render('loan/index.html.twig', [
            'loans' => $loans,
            'is_admin' => $this->isGranted('ROLE_ADMIN'),
        ]);
    }

    #[Route('/all', name: 'app_loan_all', methods: ['GET'])]
    #[IsGranted('ROLE_ADMIN')]
    public function allLoans(LoanRepository $loanRepository): Response
    {
        $loans = $loanRepository->findAllOrderedByDate();
        
        return $this->render('loan/all.html.twig', [
            'loans' => $loans,
        ]);
    }

    #[Route('/active', name: 'app_loan_active', methods: ['GET'])]
    #[IsGranted('ROLE_ADMIN')]
    public function activeLoans(LoanRepository $loanRepository): Response
    {
        $loans = $loanRepository->findActiveLoans();
        
        return $this->render('loan/all.html.twig', [
            'loans' => $loans,
            'title' => 'Emprunts actifs',
        ]);
    }

    #[Route('/overdue', name: 'app_loan_overdue', methods: ['GET'])]
    #[IsGranted('ROLE_ADMIN')]
    public function overdueLoans(LoanRepository $loanRepository): Response
    {
        $loans = $loanRepository->findOverdueLoans();
        
        return $this->render('loan/all.html.twig', [
            'loans' => $loans,
            'title' => 'Emprunts en retard',
        ]);
    }

    #[Route('/new/{id}', name: 'app_loan_new', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function new(Request $request, Book $book, EntityManagerInterface $entityManager): Response
    {
        // Vérifier si le livre est disponible
        if (!$book->isAvailable()) {
            $this->addFlash('error', 'Ce livre n\'est pas disponible pour l\'emprunt.');
            return $this->redirectToRoute('app_book_show', ['id' => $book->getId()]);
        }
        
        // Récupérer l'utilisateur/membre connecté
        /** @var User $user */
        $user = $this->getUser();
        
        // Récupérer le membre associé à l'utilisateur
        $member = $user->getMember();
        
        if (!$member) {
            $this->addFlash('error', 'Vous devez être un membre pour emprunter des livres.');
            return $this->redirectToRoute('app_book_show', ['id' => $book->getId()]);
        }
        
        // Vérifier si le membre peut emprunter
        if (!$member->canBorrow()) {
            $this->addFlash('error', 'Vous avez atteint la limite d\'emprunts (5 livres maximum).');
            return $this->redirectToRoute('app_book_show', ['id' => $book->getId()]);
        }
        
        // Vérifier le token CSRF
        if (!$this->isCsrfTokenValid('borrow' . $book->getId(), $request->request->get('_token'))) {
            $this->addFlash('error', 'Token de sécurité invalide.');
            return $this->redirectToRoute('app_book_show', ['id' => $book->getId()]);
        }
        
        // Créer un nouvel emprunt
        $loan = new Loan();
        $loan->setBook($book);
        $loan->setMember($member);
        $loan->setLoanDate(new \DateTimeImmutable());
        
        // Calculer la date de retour (30 jours à partir d'aujourd'hui)
        $dueDate = new \DateTimeImmutable('+30 days');
        $loan->setDueDate($dueDate);
        $loan->setStatus('active');
        
        // Mettre à jour le nombre d'exemplaires disponibles
        $currentAvailable = $book->getAvailableCopies();
        if ($currentAvailable > 0) {
            $book->setAvailableCopies($currentAvailable - 1);
            
            $entityManager->persist($loan);
            $entityManager->persist($book);
            $entityManager->flush();
            
            $this->addFlash('success', 'Livre emprunté avec succès ! Date de retour : ' . $loan->getDueDate()->format('d/m/Y'));
        } else {
            $this->addFlash('error', 'Plus d\'exemplaires disponibles.');
        }
        
        return $this->redirectToRoute('app_book_show', ['id' => $book->getId()]);
    }

    #[Route('/{id}', name: 'app_loan_show', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function show(Loan $loan): Response
    {
        // Vérifier que l'utilisateur a le droit de voir cet emprunt
        /** @var User $user */
        $user = $this->getUser();
        
        if (!$this->isGranted('ROLE_ADMIN') && $loan->getMember()->getUser() !== $user) {
            throw $this->createAccessDeniedException('Vous n\'avez pas accès à cet emprunt.');
        }
        
        return $this->render('loan/show.html.twig', [
            'loan' => $loan,
        ]);
    }

    #[Route('/{id}/return', name: 'app_loan_return', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function returnLoan(Request $request, Loan $loan, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('return' . $loan->getId(), $request->request->get('_token'))) {
            // Vérifier que le livre n'est pas déjà retourné
            if ($loan->getReturnedAt() === null) {
                // Marquer comme retourné
                $loan->setReturnedAt(new \DateTimeImmutable());
                $loan->setStatus('returned');
                
                // Remettre l'exemplaire disponible
                $book = $loan->getBook();
                $currentAvailable = $book->getAvailableCopies();
                $book->setAvailableCopies($currentAvailable + 1);
                
                $entityManager->persist($loan);
                $entityManager->persist($book);
                $entityManager->flush();
                
                $this->addFlash('success', 'L\'emprunt a été marqué comme retourné !');
            } else {
                $this->addFlash('warning', 'Ce livre a déjà été retourné.');
            }
        } else {
            $this->addFlash('error', 'Token de sécurité invalide.');
        }
        
        return $this->redirectToRoute('app_loan_index');
    }

    #[Route('/{id}/extend', name: 'app_loan_extend', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function extendLoan(Request $request, Loan $loan, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('extend' . $loan->getId(), $request->request->get('_token'))) {
            // Vérifier que le livre n'est pas déjà retourné
            if ($loan->getReturnedAt() === null) {
                // Prolonger de 15 jours supplémentaires
                $currentDueDate = $loan->getDueDate();
                
                // Créer une nouvelle date en ajoutant 15 jours - CORRECTION ICI
                // Convertir DateTimeImmutable en DateTime pour utiliser modify, puis reconvertir
                $tempDate = \DateTime::createFromFormat('Y-m-d H:i:s', $currentDueDate->format('Y-m-d H:i:s'));
                $tempDate->modify('+15 days');
                $newDueDate = \DateTimeImmutable::createFromMutable($tempDate);
                
                $loan->setDueDate($newDueDate);
                
                // Ajouter une note
                $currentNotes = $loan->getNotes() ?? '';
                $loan->setNotes($currentNotes . "\nProlongé le " . date('d/m/Y') . ' - Nouvelle date de retour : ' . $newDueDate->format('d/m/Y'));
                
                $entityManager->persist($loan);
                $entityManager->flush();
                
                $this->addFlash('success', 'L\'emprunt a été prolongé jusqu\'au ' . $newDueDate->format('d/m/Y'));
            } else {
                $this->addFlash('warning', 'Impossible de prolonger un emprunt déjà retourné.');
            }
        } else {
            $this->addFlash('error', 'Token de sécurité invalide.');
        }
        
        return $this->redirectToRoute('app_loan_index');
    }

    #[Route('/{id}/cancel', name: 'app_loan_cancel', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function cancelLoan(Request $request, Loan $loan, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('cancel' . $loan->getId(), $request->request->get('_token'))) {
            // Vérifier que le livre n'est pas déjà retourné
            if ($loan->getReturnedAt() === null) {
                // Remettre le livre disponible
                $book = $loan->getBook();
                $currentAvailable = $book->getAvailableCopies();
                $book->setAvailableCopies($currentAvailable + 1);
                
                // Marquer comme annulé
                $loan->setStatus('cancelled');
                $loan->setReturnedAt(new \DateTimeImmutable());
                
                // Ajouter une note
                $currentNotes = $loan->getNotes() ?? '';
                // Récupérer le nom complet de l'utilisateur
                /** @var User $currentUser */
                $currentUser = $this->getUser();
                $userFullName = $currentUser->getFullName();
                $loan->setNotes($currentNotes . "\nAnnulé le " . date('d/m/Y') . ' par ' . $userFullName);
                
                $entityManager->persist($loan);
                $entityManager->persist($book);
                $entityManager->flush();
                
                $this->addFlash('success', 'L\'emprunt a été annulé et le livre est de nouveau disponible.');
            } else {
                $this->addFlash('warning', 'Impossible d\'annuler un emprunt déjà retourné.');
            }
        } else {
            $this->addFlash('error', 'Token de sécurité invalide.');
        }
        
        return $this->redirectToRoute('app_loan_index');
    }

    #[Route('/{id}/edit', name: 'app_loan_edit', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function edit(Request $request, Loan $loan, EntityManagerInterface $entityManager): Response
    {
        if ($request->isMethod('POST')) {
            if ($this->isCsrfTokenValid('edit' . $loan->getId(), $request->request->get('_token'))) {
                // Récupérer les données du formulaire
                $dueDateString = $request->request->get('due_date');
                $status = $request->request->get('status');
                $notes = $request->request->get('notes');
                
                // Mettre à jour la date de retour
                if ($dueDateString) {
                    try {
                        $dueDate = new \DateTimeImmutable($dueDateString);
                        $loan->setDueDate($dueDate);
                    } catch (\Exception $e) {
                        $this->addFlash('error', 'Format de date invalide.');
                    }
                }
                
                // Mettre à jour le statut
                if (in_array($status, ['active', 'overdue', 'returned', 'cancelled'])) {
                    $loan->setStatus($status);
                    
                    // Si marqué comme retourné, mettre à jour returnedAt
                    if ($status === 'returned' && $loan->getReturnedAt() === null) {
                        $loan->setReturnedAt(new \DateTimeImmutable());
                        
                        // Remettre le livre disponible si ce n'est pas déjà fait
                        if ($loan->getBook()->getAvailableCopies() < $loan->getBook()->getTotalCopies()) {
                            $book = $loan->getBook();
                            $currentAvailable = $book->getAvailableCopies();
                            $book->setAvailableCopies($currentAvailable + 1);
                            $entityManager->persist($book);
                        }
                    }
                }
                
                // Mettre à jour les notes
                if ($notes !== null) {
                    $loan->setNotes($notes);
                }
                
                $entityManager->persist($loan);
                $entityManager->flush();
                
                $this->addFlash('success', 'L\'emprunt a été modifié avec succès !');
                
                return $this->redirectToRoute('app_loan_show', ['id' => $loan->getId()]);
            } else {
                $this->addFlash('error', 'Token de sécurité invalide.');
            }
        }
        
        return $this->render('loan/edit.html.twig', [
            'loan' => $loan,
        ]);
    }

    #[Route('/{id}', name: 'app_loan_delete', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function delete(Request $request, Loan $loan, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete' . $loan->getId(), $request->request->get('_token'))) {
            // Si le livre n'est pas encore retourné, le remettre disponible
            if ($loan->getReturnedAt() === null) {
                $book = $loan->getBook();
                $currentAvailable = $book->getAvailableCopies();
                $book->setAvailableCopies($currentAvailable + 1);
                $entityManager->persist($book);
            }
            
            $entityManager->remove($loan);
            $entityManager->flush();
            
            $this->addFlash('success', 'L\'emprunt a été supprimé avec succès !');
        } else {
            $this->addFlash('error', 'Token de sécurité invalide.');
        }
        
        return $this->redirectToRoute('app_loan_index');
    }

    #[Route('/stats/overview', name: 'app_loan_stats', methods: ['GET'])]
    #[IsGranted('ROLE_ADMIN')]
    public function statistics(LoanRepository $loanRepository): Response
    {
        $totalLoans = $loanRepository->count([]);
        $activeLoans = $loanRepository->count(['status' => 'active']);
        $overdueLoans = $loanRepository->findOverdueLoans();
        $returnedLoans = $loanRepository->count(['status' => 'returned']);
        
        // Récupérer les emprunts par mois (pour graphique)
        $loansByMonth = $loanRepository->findLoansByMonth();
        
        // Récupérer les livres les plus empruntés
        $mostBorrowedBooks = $loanRepository->findMostBorrowedBooks(10);
        
        // Récupérer les membres les plus actifs
        $mostActiveMembers = $loanRepository->findMostActiveMembers(10);
        
        // Obtenir les statistiques générales
        $statistics = $loanRepository->getLoanStatistics();
        
        return $this->render('loan/stats.html.twig', [
            'totalLoans' => $totalLoans,
            'activeLoans' => $activeLoans,
            'overdueLoansCount' => count($overdueLoans),
            'returnedLoans' => $returnedLoans,
            'loansByMonth' => $loansByMonth,
            'mostBorrowedBooks' => $mostBorrowedBooks,
            'mostActiveMembers' => $mostActiveMembers,
            'statistics' => $statistics,
        ]);
    }

    #[Route('/search', name: 'app_loan_search', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function search(Request $request, LoanRepository $loanRepository): Response
    {
        $criteria = [];
        $loans = [];
        
        if ($request->isMethod('POST')) {
            $criteria = [
                'book_title' => $request->request->get('book_title', ''),
                'member_name' => $request->request->get('member_name', ''),
                'status' => $request->request->get('status', ''),
                'start_date' => $request->request->get('start_date', ''),
                'end_date' => $request->request->get('end_date', ''),
                'overdue_only' => $request->request->get('overdue_only', false),
            ];
            
            $loans = $loanRepository->searchLoans($criteria);
        }
        
        return $this->render('loan/search.html.twig', [
            'loans' => $loans,
            'criteria' => $criteria,
        ]);
    }
}