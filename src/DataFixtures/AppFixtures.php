<?php

namespace App\DataFixtures;

use App\Entity\User;
use App\Entity\Member;
use App\Entity\Book;
use App\Entity\Author;
use App\Entity\Category;
use App\Entity\Loan;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    private UserPasswordHasherInterface $passwordHasher;

    public function __construct(UserPasswordHasherInterface $passwordHasher)
    {
        $this->passwordHasher = $passwordHasher;
    }

    public function load(ObjectManager $manager): void
    {
        $this->loadUsersAndMembers($manager);
        $this->loadCategories($manager);
        $this->loadAuthors($manager);
        $this->loadBooks($manager);
        $this->loadLoans($manager);

        $manager->flush();
    }

    private function loadUsersAndMembers(ObjectManager $manager): void
    {
        // Admin user
        $admin = new User();
        $admin->setEmail('admin@bibliotheque.edu');
        $admin->setFirstName('Admin');
        $admin->setLastName('System');
        $admin->setRoles(['ROLE_ADMIN', 'ROLE_USER']);
        $admin->setPassword($this->passwordHasher->hashPassword($admin, 'admin123'));
        $admin->setIsVerified(true);
        $manager->persist($admin);

        // Admin member
        $adminMember = new Member();
        $adminMember->setUser($admin);
        $adminMember->setMembershipType('staff');
        $adminMember->setStatus('active');
        $manager->persist($adminMember);
        
        // Store references
        $this->addReference('user_admin', $admin);
        $this->addReference('member_admin', $adminMember);

        // Regular users/members
        $firstNames = ['Jean', 'Marie', 'Pierre', 'Sophie', 'Luc'];
        $lastNames = ['Dupont', 'Martin', 'Bernard', 'Petit', 'Durand'];
        $faculties = ['Sciences', 'Lettres', 'Droit', 'Médecine', 'Ingénierie'];
        
        for ($i = 1; $i <= 5; $i++) {
            $user = new User();
            $user->setEmail("user{$i}@example.com");
            $user->setFirstName($firstNames[$i-1]);
            $user->setLastName($lastNames[$i-1]);
            $user->setRoles(['ROLE_USER']);
            $user->setPassword($this->passwordHasher->hashPassword($user, 'password123'));
            $user->setIsVerified(true);
            $manager->persist($user);

            $member = new Member();
            $member->setUser($user);
            $member->setStudentId('ETU' . str_pad($i, 7, '0', STR_PAD_LEFT));
            $member->setFaculty($faculties[$i-1]);
            $member->setDepartment('Informatique');
            $member->setMembershipType('student');
            $member->setStatus('active');
            $manager->persist($member);
            
            // Store references
            $this->addReference("user_{$i}", $user);
            $this->addReference("member_{$i}", $member);
        }
    }

    private function loadCategories(ObjectManager $manager): void
    {
        $categories = [
            'Roman' => 'Romans de fiction',
            'Science-fiction' => 'Livres de science-fiction',
            'Fantastique' => 'Littérature fantastique',
            'Policier' => 'Romans policiers',
        ];

        foreach ($categories as $name => $description) {
            $category = new Category();
            $category->setName($name);
            $category->setDescription($description);
            $category->setSlug(strtolower(str_replace(' ', '-', $name)));
            $manager->persist($category);
            $this->addReference('category_' . $name, $category);
        }
    }

    private function loadAuthors(ObjectManager $manager): void
    {
        $authors = [
            ['Victor', 'Hugo'],
            ['Jules', 'Verne'],
            ['George', 'Orwell'],
            ['J.K.', 'Rowling'],
            ['Stephen', 'King'],
        ];

        foreach ($authors as $index => $authorNames) {
            $author = new Author();
            $author->setFirstName($authorNames[0]);
            $author->setLastName($authorNames[1]);
            $manager->persist($author);
            $this->addReference('author_' . ($index + 1), $author);
        }
    }

    private function loadBooks(ObjectManager $manager): void
    {
        // First flush to save all references
        $manager->flush();
        
        $booksData = [
            ['Les Misérables', '978-2-07-036822-8', 1, ['Roman']],
            ['1984', '978-2-07-036822-9', 2, ['Science-fiction']],
            ['Harry Potter', '978-2-07-036823-0', 4, ['Fantastique']],
            ['Le Seigneur des Anneaux', '978-2-07-036823-1', 3, ['Fantastique']],
        ];

        foreach ($booksData as $index => $bookData) {
            $book = new Book();
            $book->setTitle($bookData[0]);
            $book->setIsbn($bookData[1]);
            $book->setPublicationDate(new \DateTimeImmutable('2000-01-01'));
            $book->setTotalCopies(5);
            $book->setAvailableCopies(3);
            $book->setPublisher('Gallimard');
            $book->setLanguage('Français');
            $book->setPageCount(300);
            $book->setDescription('Description du livre');
            
            // Get author
            $author = $this->getReference('author_' . $bookData[2], Author::class);
            $book->setAuthor($author);

            // Add categories
            foreach ($bookData[3] as $categoryName) {
                $category = $this->getReference('category_' . $categoryName, Category::class);
                $book->addCategory($category);
            }

            $manager->persist($book);
            $this->addReference('book_' . ($index + 1), $book);
        }
        
        $manager->flush();
    }

    private function loadLoans(ObjectManager $manager): void
    {
        // Create loans for the first 3 books
        for ($i = 1; $i <= 3; $i++) {
            $loan = new Loan();
            
            $book = $this->getReference('book_' . $i, Book::class);
            $member = $this->getReference('member_1', Member::class);
            
            $loan->setBook($book);
            $loan->setMember($member);
            
            $loanDate = new \DateTimeImmutable('-30 days');
            $loan->setLoanDate($loanDate);
            
            $dueDate = $loanDate->modify('+21 days');
            $loan->setDueDate($dueDate);
            
            if ($i === 1) {
                $loan->setStatus('returned');
                $loan->setReturnedAt($loanDate->modify('+14 days'));
            } elseif ($i === 2) {
                $loan->setStatus('active');
                $book->setAvailableCopies($book->getAvailableCopies() - 1);
                $manager->persist($book);
            } else {
                $loan->setStatus('overdue');
                $book->setAvailableCopies($book->getAvailableCopies() - 1);
                $manager->persist($book);
            }
            
            $manager->persist($loan);
        }
    }
}