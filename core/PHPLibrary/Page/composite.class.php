<?php

namespace core\PHPLibrary\Page;

use \core\PHPLibrary\InterfacePage as InterfacePage;
use \core\PHPLibrary\SystemCore as CMSCore;
use \core\PHPLibrary\CoreInterface as CoreInterface;
use \core\PHPLibrary\Page as Page;

class PageComposite implements InterfacePage
{
  public string $assembled = '';
  public $page;

  public function __construct(
    public CoreInterface $CMSCore,
    public InterfacePage $pageInstance
  ) {}

  public function assembly() : void
  {
    // Создаем экземпляр нашего класса для сборных страниц
    $page = new PageCompositePage($this->CMSCore, $this->pageInstance);
    $page->assembly();
    
    // Передаем собранный HTML дальше
    $this->assembled = $page->assembled;
  }
}