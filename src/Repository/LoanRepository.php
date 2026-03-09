<?php

namespace App\Repository;

use App\Entity\Loan;
use App\Entity\Member;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Loan>
 */
class LoanRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Loan::class);
    }

    /**
     * Récupère tous les emprunts triés par date (plus récent en premier)
     */
    public function findAllOrderedByDate(): array
    {
        return $this->createQueryBuilder('l')
            ->leftJoin('l.book', 'b')
            ->leftJoin('l.member', 'm')
            ->leftJoin('m.user', 'u')
            ->orderBy('l.loanDate', 'DESC')
            ->addOrderBy('l.id', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Récupère tous les emprunts d'un membre spécifique
     */
    public function findByMember(Member $member): array
    {
        return $this->createQueryBuilder('l')
            ->leftJoin('l.book', 'b')
            ->where('l.member = :member')
            ->setParameter('member', $member)
            ->orderBy('l.loanDate', 'DESC')
            ->addOrderBy('l.id', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Récupère les emprunts actifs
     */
    public function findActiveLoans(): array
    {
        return $this->createQueryBuilder('l')
            ->leftJoin('l.book', 'b')
            ->leftJoin('l.member', 'm')
            ->leftJoin('m.user', 'u')
            ->where('l.status = :status')
            ->setParameter('status', 'active')
            ->orderBy('l.dueDate', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Récupère les emprunts en retard
     */
    public function findOverdueLoans(): array
    {
        $now = new \DateTimeImmutable();
        
        return $this->createQueryBuilder('l')
            ->leftJoin('l.book', 'b')
            ->leftJoin('l.member', 'm')
            ->leftJoin('m.user', 'u')
            ->where('l.status = :status')
            ->andWhere('l.dueDate < :now')
            ->andWhere('l.returnedAt IS NULL')
            ->setParameter('status', 'active')
            ->setParameter('now', $now)
            ->orderBy('l.dueDate', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Récupère les emprunts par mois pour les statistiques
     */
    public function findLoansByMonth(?int $year = null): array
    {
        if ($year === null) {
            $year = (int) date('Y');
        }
        
        $startDate = new \DateTimeImmutable($year . '-01-01');
        $endDate = new \DateTimeImmutable($year . '-12-31');
        
        return $this->createQueryBuilder('l')
            ->select('
                MONTH(l.loanDate) as month,
                COUNT(l.id) as loan_count,
                SUM(CASE WHEN l.status = :returnedStatus THEN 1 ELSE 0 END) as returned_count,
                SUM(CASE WHEN l.returnedAt IS NOT NULL AND l.dueDate < l.returnedAt THEN 1 ELSE 0 END) as late_return_count
            ')
            ->where('l.loanDate >= :startDate')
            ->andWhere('l.loanDate <= :endDate')
            ->setParameter('startDate', $startDate)
            ->setParameter('endDate', $endDate)
            ->setParameter('returnedStatus', 'returned')
            ->groupBy('month')
            ->orderBy('month', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Récupère les livres les plus empruntés
     */
    public function findMostBorrowedBooks(int $limit = 10): array
    {
        return $this->createQueryBuilder('l')
            ->select('
                b.id as book_id,
                b.title as book_title,
                COUNT(l.id) as borrow_count
            ')
            ->leftJoin('l.book', 'b')
            ->groupBy('b.id')
            ->orderBy('borrow_count', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Récupère les membres les plus actifs
     */
    public function findMostActiveMembers(int $limit = 10): array
    {
        return $this->createQueryBuilder('l')
            ->select('
                m.id as member_id,
                u.firstName as first_name,
                u.lastName as last_name,
                COUNT(l.id) as loan_count,
                SUM(CASE WHEN l.status = :returnedStatus THEN 1 ELSE 0 END) as returned_count
            ')
            ->leftJoin('l.member', 'm')
            ->leftJoin('m.user', 'u')
            ->setParameter('returnedStatus', 'returned')
            ->groupBy('m.id')
            ->orderBy('loan_count', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Récupère les emprunts en cours pour un livre spécifique
     */
    public function findActiveLoansForBook($bookId): array
    {
        return $this->createQueryBuilder('l')
            ->leftJoin('l.member', 'm')
            ->leftJoin('m.user', 'u')
            ->where('l.book = :bookId')
            ->andWhere('l.returnedAt IS NULL')
            ->andWhere('l.status = :status')
            ->setParameter('bookId', $bookId)
            ->setParameter('status', 'active')
            ->orderBy('l.dueDate', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Vérifie si un membre a déjà emprunté un livre spécifique
     */
    public function hasMemberBorrowedBook(Member $member, $bookId): bool
    {
        $result = $this->createQueryBuilder('l')
            ->select('COUNT(l.id)')
            ->where('l.member = :member')
            ->andWhere('l.book = :bookId')
            ->andWhere('l.returnedAt IS NULL')
            ->setParameter('member', $member)
            ->setParameter('bookId', $bookId)
            ->getQuery()
            ->getSingleScalarResult();
        
        return $result > 0;
    }

    /**
     * Récupère l'historique complet des emprunts pour un livre
     */
    public function findLoanHistoryForBook($bookId): array
    {
        return $this->createQueryBuilder('l')
            ->leftJoin('l.member', 'm')
            ->leftJoin('m.user', 'u')
            ->where('l.book = :bookId')
            ->setParameter('bookId', $bookId)
            ->orderBy('l.loanDate', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Récupère les emprunts qui expirent bientôt (dans les 3 prochains jours)
     */
    public function findLoansExpiringSoon(): array
    {
        $now = new \DateTimeImmutable();
        $threeDaysLater = new \DateTimeImmutable('+3 days');
        
        return $this->createQueryBuilder('l')
            ->leftJoin('l.book', 'b')
            ->leftJoin('l.member', 'm')
            ->leftJoin('m.user', 'u')
            ->where('l.status = :status')
            ->andWhere('l.dueDate BETWEEN :now AND :threeDaysLater')
            ->andWhere('l.returnedAt IS NULL')
            ->setParameter('status', 'active')
            ->setParameter('now', $now)
            ->setParameter('threeDaysLater', $threeDaysLater)
            ->orderBy('l.dueDate', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Récupère les statistiques générales des emprunts
     */
    public function getLoanStatistics(): array
    {
        $now = new \DateTimeImmutable();
        $oneMonthAgo = new \DateTimeImmutable('-1 month');
        $oneYearAgo = new \DateTimeImmutable('-1 year');
        
        $totalLoans = $this->createQueryBuilder('l')
            ->select('COUNT(l.id)')
            ->getQuery()
            ->getSingleScalarResult();
        
        $activeLoans = $this->createQueryBuilder('l')
            ->select('COUNT(l.id)')
            ->where('l.status = :status')
            ->andWhere('l.returnedAt IS NULL')
            ->setParameter('status', 'active')
            ->getQuery()
            ->getSingleScalarResult();
        
        $loansThisMonth = $this->createQueryBuilder('l')
            ->select('COUNT(l.id)')
            ->where('l.loanDate >= :oneMonthAgo')
            ->setParameter('oneMonthAgo', $oneMonthAgo)
            ->getQuery()
            ->getSingleScalarResult();
        
        $loansThisYear = $this->createQueryBuilder('l')
            ->select('COUNT(l.id)')
            ->where('l.loanDate >= :oneYearAgo')
            ->setParameter('oneYearAgo', $oneYearAgo)
            ->getQuery()
            ->getSingleScalarResult();
        
        $avgLoanDuration = $this->createQueryBuilder('l')
            ->select('AVG(TIMESTAMPDIFF(DAY, l.loanDate, l.returnedAt))')
            ->where('l.returnedAt IS NOT NULL')
            ->getQuery()
            ->getSingleScalarResult();
        
        $lateReturns = $this->createQueryBuilder('l')
            ->select('COUNT(l.id)')
            ->where('l.returnedAt IS NOT NULL')
            ->andWhere('l.returnedAt > l.dueDate')
            ->getQuery()
            ->getSingleScalarResult();
        
        return [
            'total_loans' => (int) $totalLoans,
            'active_loans' => (int) $activeLoans,
            'loans_this_month' => (int) $loansThisMonth,
            'loans_this_year' => (int) $loansThisYear,
            'avg_loan_duration' => $avgLoanDuration ? round((float) $avgLoanDuration, 1) : 0,
            'late_returns' => (int) $lateReturns,
            'late_return_percentage' => $totalLoans > 0 ? round(($lateReturns / $totalLoans) * 100, 1) : 0,
        ];
    }

    /**
     * Recherche des emprunts par critères multiples
     */
    public function searchLoans(array $criteria): array
    {
        $queryBuilder = $this->createQueryBuilder('l')
            ->leftJoin('l.book', 'b')
            ->leftJoin('l.member', 'm')
            ->leftJoin('m.user', 'u')
            ->orderBy('l.loanDate', 'DESC');
        
        if (!empty($criteria['book_title'])) {
            $queryBuilder->andWhere('b.title LIKE :bookTitle')
                ->setParameter('bookTitle', '%' . $criteria['book_title'] . '%');
        }
        
        if (!empty($criteria['member_name'])) {
            $queryBuilder->andWhere('u.firstName LIKE :memberName OR u.lastName LIKE :memberName')
                ->setParameter('memberName', '%' . $criteria['member_name'] . '%');
        }
        
        if (!empty($criteria['status'])) {
            $queryBuilder->andWhere('l.status = :status')
                ->setParameter('status', $criteria['status']);
        }
        
        if (!empty($criteria['start_date'])) {
            $queryBuilder->andWhere('l.loanDate >= :startDate')
                ->setParameter('startDate', new \DateTimeImmutable($criteria['start_date']));
        }
        
        if (!empty($criteria['end_date'])) {
            $queryBuilder->andWhere('l.loanDate <= :endDate')
                ->setParameter('endDate', new \DateTimeImmutable($criteria['end_date']));
        }
        
        if (!empty($criteria['overdue_only'])) {
            $now = new \DateTimeImmutable();
            $queryBuilder->andWhere('l.dueDate < :now')
                ->andWhere('l.returnedAt IS NULL')
                ->setParameter('now', $now);
        }
        
        return $queryBuilder->getQuery()->getResult();
    }

    /**
     * Compte le nombre d'emprunts actifs par membre
     */
    public function countActiveLoansByMember(): array
    {
        return $this->createQueryBuilder('l')
            ->select('
                m.id as member_id,
                u.firstName as first_name,
                u.lastName as last_name,
                COUNT(l.id) as active_loans_count
            ')
            ->leftJoin('l.member', 'm')
            ->leftJoin('m.user', 'u')
            ->where('l.status = :status')
            ->andWhere('l.returnedAt IS NULL')
            ->setParameter('status', 'active')
            ->groupBy('m.id')
            ->orderBy('active_loans_count', 'DESC')
            ->getQuery()
            ->getResult();
    }

    //    /**
    //     * @return Loan[] Returns an array of Loan objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('l')
    //            ->andWhere('l.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('l.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?Loan
    //    {
    //        return $this->createQueryBuilder('l')
    //            ->andWhere('l.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
}