<?php
declare(strict_types=1);

namespace ShubhamCodes\ExchangeConverter\Test\Integration;

use Magento\Authorization\Model\RulesFactory;
use Magento\Framework\Acl\Builder;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\Request\Http;
use Magento\TestFramework\Bootstrap;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\TestCase\AbstractBackendController;
use Magento\User\Model\User;

/** Dispatch the stock Admin save action as a persisted, limited-role user. */
#[AppArea('adminhtml')]
class ExchangeConverterConfigAclTest extends AbstractBackendController
{
    /**
     * @inheritDoc
     * @magentoDataFixture Magento/User/_files/user_with_custom_role.php
     */
    public function testAclHasAccess(): void
    {
        $this->saveAsRole('ShubhamCodes_ExchangeConverter::settings');
        self::assertSame(302, $this->getResponse()->getHttpResponseCode());
        self::assertSame('JPY', $this->savedBase());
    }

    /**
     * @inheritDoc
     * @magentoDataFixture Magento/User/_files/user_with_custom_role.php
     */
    public function testAclNoAccess(): void
    {
        $before = $this->savedBase();
        self::assertNotSame('JPY', $before);
        $this->saveAsRole('Magento_Backend::dashboard');
        self::assertSame(403, $this->getResponse()->getHttpResponseCode());
        self::assertSame($before, $this->savedBase());
    }

    /**
     * Grant one resource, start a new session for the fixture user and submit a real config form.
     *
     * @param string $resource
     */
    private function saveAsRole(string $resource): void
    {
        $user = $this->_objectManager->create(User::class)->loadByUsername('customRoleUser');
        self::assertNotEmpty($user->getId());
        $this->_objectManager->get(RulesFactory::class)->create()
            ->setRoleId($user->getRole()->getId())->setResources([$resource])->saveRel();
        $this->_objectManager->get(Builder::class)->resetRuntimeAcl();
        $this->_auth->login('customRoleUser', Bootstrap::ADMIN_PASSWORD);
        $this->getRequest()->setMethod(Http::METHOD_POST)->setParams(['section' => 'exchangeconverter'])
            ->setPostValue(['groups' => ['display' => ['fields' => ['base' => ['value' => 'JPY']]]]]);
        $this->dispatch('backend/admin/system_config/save');
    }

    /**
     * Read back the persisted store setting.
     */
    private function savedBase(): string
    {
        return (string)$this->_objectManager->get(ScopeConfigInterface::class)
            ->getValue('exchangeconverter/display/base');
    }
}
