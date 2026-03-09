<?php

namespace App\Entity;

use App\Repository\MemberRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: MemberRepository::class)]
class Member
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\OneToOne(inversedBy: 'member', cascade: ['persist', 'remove'])]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull]
    private ?User $user = null;

    #[ORM\Column(length: 20, nullable: true, unique: true)]
    private ?string $studentId = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $faculty = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $department = null;

    #[ORM\Column(type: 'datetime_immutable')]
    private ?\DateTimeImmutable $registrationDate = null;

    #[ORM\Column(length: 20)]
    #[Assert\Choice(['student', 'teacher', 'staff'])]
    private string $membershipType = 'student';

    #[ORM\Column(length: 20)]
    #[Assert\Choice(['active', 'inactive', 'suspended'])]
    private string $status = 'active';

    #[ORM\OneToMany(targetEntity: Loan::class, mappedBy: 'member')]
    private Collection $loans;

    public function __construct()
    {
        $this->registrationDate = new \DateTimeImmutable();
        $this->loans = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): static
    {
        $this->user = $user;

        // Mettre à jour la relation inverse si nécessaire
        if ($user !== null && $user->getMember() !== $this) {
            $user->setMember($this);
        }

        return $this;
    }

    public function getStudentId(): ?string
    {
        return $this->studentId;
    }

    public function setStudentId(?string $studentId): static
    {
        $this->studentId = $studentId;

        return $this;
    }

    public function getFaculty(): ?string
    {
        return $this->faculty;
    }

    public function setFaculty(?string $faculty): static
    {
        $this->faculty = $faculty;

        return $this;
    }

    public function getDepartment(): ?string
    {
        return $this->department;
    }

    public function setDepartment(?string $department): static
    {
        $this->department = $department;

        return $this;
    }

    public function getRegistrationDate(): ?\DateTimeImmutable
    {
        return $this->registrationDate;
    }

    public function setRegistrationDate(\DateTimeImmutable $registrationDate): static
    {
        $this->registrationDate = $registrationDate;

        return $this;
    }

    public function getMembershipType(): string
    {
        return $this->membershipType;
    }

    public function setMembershipType(string $membershipType): static
    {
        $this->membershipType = $membershipType;

        return $this;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): static
    {
        $this->status = $status;

        return $this;
    }

    /**
     * @return Collection<int, Loan>
     */
    public function getLoans(): Collection
    {
        return $this->loans;
    }

    public function addLoan(Loan $loan): static
    {
        if (!$this->loans->contains($loan)) {
            $this->loans->add($loan);
            $loan->setMember($this);
        }

        return $this;
    }

    public function removeLoan(Loan $loan): static
    {
        if ($this->loans->removeElement($loan)) {
            // set the owning side to null (unless already changed)
            if ($loan->getMember() === $this) {
                $loan->setMember(null);
            }
        }

        return $this;
    }

    public function getFullName(): string
    {
        return $this->user ? $this->user->getFullName() : 'Membre sans nom';
    }

    public function getEmail(): string
    {
        return $this->user ? $this->user->getEmail() : '';
    }

    public function hasActiveLoans(): bool
    {
        foreach ($this->loans as $loan) {
            if (in_array($loan->getStatus(), ['active', 'overdue'])) {
                return true;
            }
        }
        return false;
    }

    public function getActiveLoans(): Collection
    {
        return $this->loans->filter(function(Loan $loan) {
            return in_array($loan->getStatus(), ['active', 'overdue']);
        });
    }

    public function getPendingLoans(): Collection
    {
        return $this->loans->filter(function(Loan $loan) {
            return $loan->getStatus() === 'pending';
        });
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function canBorrow(): bool
    {
        if (!$this->isActive()) {
            return false;
        }

        // Limite d'emprunts : 5 livres maximum
        return $this->getActiveLoans()->count() < 5;
    }

    public function __toString(): string
    {
        return $this->getFullName() ?: 'Membre #' . $this->id;
    }
}