<?php

declare(strict_types=1);

namespace Juliaaan1\OAuth2\Client\Provider;

use League\OAuth2\Client\Provider\ResourceOwnerInterface;

class Bitrix24ResourceOwner implements ResourceOwnerInterface {
    protected array $response;

    public function __construct(array $response) {
        $this->response = $response['result'];
    }

    public function getId(): int {
        return (int) $this->response['ID'];
    }

    public function getXmlId(): string {
        return $this->response['XML_ID'];
    }

    public function getActive(): bool {
        return $this->response['ACTIVE'];
    }

    public function getName(): string {
        return $this->response['NAME'];
    }

    public function getLastName(): string {
        return $this->response['LAST_NAME'];
    }

    public function getSecondName(): string {
        return $this->response['SECOND_NAME'];
    }

    public function getIsOnline(): bool {
        return $this->response['IS_ONLINE'] === 'Y';
    }

    public function getTimeZone(): string {
        return $this->response['TIME_ZONE'];
    }

    public function getTimestampX(): string {
        return $this->response['TIMESTAMP_X'];
    }

    public function getDateRegister(): string {
        return $this->response['DATE_REGISTER'];
    }

    public function getPersonalGender(): string {
        return $this->response['PERSONAL_GENDER'];
    }

    public function getPersonalBirthday(): string {
        return $this->response['PERSONAL_BIRTHDAY'];
    }

    public function getPersonalPhoto(): string {
        return $this->response['PERSONAL_PHOTO'];
    }

    public function getPersonalCity(): string {
        return $this->response['PERSONAL_CITY'];
    }

    public function getWorkPosition(): string {
        return $this->response['WORK_POSITION'];
    }

    public function getLastActivityDate(): string {
        return $this->response['LAST_ACTIVITY_DATE'];
    }

    public function getEmploymentDate(): string {
        return $this->response['UF_EMPLOYMENT_DATE'];
    }

    /**
     * @return int[]
     */
    public function getDepartments(): array {
        return $this->response['UF_DEPARTMENT'];
    }

    public function toArray(): array {
        return $this->response;
    }
}
