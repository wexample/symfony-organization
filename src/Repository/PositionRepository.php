<?php

namespace Wexample\SymfonyOrganization\Repository;

use DateTimeInterface;
use Doctrine\DBAL\Types\Types;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Wexample\SymfonyHelpers\Repository\AbstractRepository;
use Wexample\SymfonyOrganization\Entity\Organization;
use Wexample\SymfonyOrganization\Entity\Position;
use Wexample\SymfonyPerson\Entity\Person;

/**
 * @method Position|null find($id, $lockMode = null, $lockVersion = null)
 * @method Position      saveNewPosition(Person $person, string $title, ?Organization $organization = null)
 */
class PositionRepository extends AbstractRepository
{
    public static function getEntityClassName(): string
    {
        return Position::class;
    }

    public function createNewPosition(
        Person $person,
        string $title,
        ?Organization $organization = null
    ): Position {
        return new Position($person, $title, $organization);
    }

    public function findOneByExternalReference(string $externalReference): ?Position
    {
        return $this->findOneBy(['externalReference' => $externalReference]);
    }

    /**
     * Their positions, the latest first, the undated last.
     *
     * @return list<Position>
     */
    public function findByPerson(Person $person): array
    {
        // DQL has no NULLS LAST, and PostgreSQL puts nulls first in a descending order.
        return $this->createQueryBuilder('position')
            ->addSelect('CASE WHEN position.dateStart IS NULL THEN 1 ELSE 0 END AS HIDDEN undated')
            ->where('position.person = :person')
            ->setParameter('person', $person->getId(), UuidType::NAME)
            ->orderBy('undated', 'ASC')
            ->addOrderBy('position.dateStart', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * What $person held on $date: the capacities they could speak in that day.
     *
     * @return list<Position>
     */
    public function findHeldAt(
        Person $person,
        DateTimeInterface $date
    ): array {
        return $this->createQueryBuilder('position')
            ->where('position.person = :person')
            ->andWhere('position.dateStart IS NULL OR position.dateStart <= :date')
            ->andWhere('position.dateEnd IS NULL OR position.dateEnd >= :date')
            ->setParameter('person', $person->getId(), UuidType::NAME)
            ->setParameter('date', $date, Types::DATE_IMMUTABLE)
            ->getQuery()
            ->getResult();
    }

    /**
     * How many people held a position in each organization of a kind, by
     * organization id: the size of a party, of a government.
     *
     * @return array<string, int>
     */
    public function countPeopleByOrganizationKind(string $kind): array
    {
        $rows = $this->createQueryBuilder('position')
            ->select('IDENTITY(position.organization) AS organizationId')
            ->addSelect('COUNT(DISTINCT position.person) AS people')
            ->innerJoin('position.organization', 'organization')
            ->where('organization.kind = :kind')
            ->setParameter('kind', $kind)
            ->groupBy('position.organization')
            ->getQuery()
            ->getScalarResult();

        return array_column(array_map(static fn (array $row): array => [(string) $row['organizationId'], (int) $row['people']], $rows), 1, 0);
    }

    /**
     * How many people held a position in each of these organizations, by
     * organization id: none held there, none listed.
     *
     * @param list<Organization> $organizations
     *
     * @return array<string, int>
     */
    public function countPeopleByOrganizations(array $organizations): array
    {
        if ([] === $organizations) {
            return [];
        }

        $rows = $this->createQueryBuilder('position')
            ->select('IDENTITY(position.organization) AS organizationId')
            ->addSelect('COUNT(DISTINCT position.person) AS people')
            ->where('position.organization IN (:organizations)')
            ->setParameter('organizations', $organizations)
            ->groupBy('position.organization')
            ->getQuery()
            ->getScalarResult();

        return array_column(array_map(static fn (array $row): array => [(string) $row['organizationId'], (int) $row['people']], $rows), 1, 0);
    }

    /**
     * Who held a position there, the earliest first.
     *
     * @return list<Position>
     */
    public function findByOrganization(Organization $organization): array
    {
        return $this->createQueryBuilder('position')
            ->where('position.organization = :organization')
            ->setParameter('organization', $organization->getId(), UuidType::NAME)
            ->orderBy('position.dateStart', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Who holds or held a position there, a page of them: those holding one
     * now first, then the others by when they left, the latest first; each
     * with their person.
     *
     * @return list<Position>
     */
    public function findLatestByOrganization(
        Organization $organization,
        int $limit,
        int $offset = 0
    ): array {
        return $this->createQueryBuilder('position')
            ->addSelect('person')
            ->addSelect('CASE WHEN position.dateEnd IS NULL THEN 0 ELSE 1 END AS HIDDEN ended')
            ->innerJoin('position.person', 'person')
            ->where('position.organization = :organization')
            ->setParameter('organization', $organization->getId(), UuidType::NAME)
            ->orderBy('ended', 'ASC')
            ->addOrderBy('position.dateEnd', 'DESC')
            ->addOrderBy('position.dateStart', 'DESC')
            ->addOrderBy('person.displayName', 'ASC')
            ->setFirstResult($offset)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function countByOrganization(Organization $organization): int
    {
        return (int) $this->createQueryBuilder('position')
            ->select('COUNT(position.id)')
            ->where('position.organization = :organization')
            ->setParameter('organization', $organization->getId(), UuidType::NAME)
            ->getQuery()
            ->getSingleScalarResult();
    }
}
