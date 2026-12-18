<?php

namespace EslovCustomisation;

class App
{
    /**
     * @var object[]
     */
    private array $instances = [];

    public function __construct()
    {
        $this->registerInstances();
    }

    /**
     * Register customisation class instances. Each class wires hooks in __construct().
     */
    private function registerInstances(): void
    {
        $classes = [
            Customisations\Config::class,
            Customisations\CustomCssCapability::class,
            Customisations\JobPostingEthicsPolicyShim::class,
            Customisations\ContentSecurityPolicy::class,
            Customisations\Smtp::class,
            Customisations\RevisionNotificationRecipients::class,
            Customisations\SiteStyles::class,
            Customisations\BaseFontSizeOption::class,
            Customisations\SiteScripts::class,
            Customisations\ImageContainerQueries::class,
            Customisations\BrandedBorder::class,
            Customisations\ModularityColumnWidth::class,
            Customisations\Templates::class,
            Customisations\TopSidebarLayout::class,
            Customisations\NestedModularityShortcodes::class,
            Customisations\FilteredContentEmptyParagraphs::class,
            Customisations\ManualInputLinkNormalize::class,
            Customisations\FilesListFileLinks::class,
            Customisations\CustomerFeedback::class,
            Admin\CustomerFeedbackSettings::class,
            AcfFields\BrandPaletteFields::class,
            Customisations\BrandPaletteOverride::class,
            AcfFields\MatomoTrackingFields::class,
            Customisations\MatomoTracking::class,
            AcfFields\CategoryHideInPublicFormField::class,
            Customisations\HideInternalCategoriesFromPublicForm::class,
            Customisations\EventFormNoPastDates::class,
            AcfFields\ModNavigationFields::class,
            Customisations\RecommendRekAiFields::class,
            AcfFields\RekAiCredentialsFields::class,
            AcfFields\ModQuestionsFields::class,
            AcfFields\ModPostsFilteringFields::class,
            AcfFields\PageNavigationDescriptionField::class,
            AcfFields\PageSectionStartField::class,
            AcfFields\TermRedirectToField::class,
            Customisations\SingularTaxonomyCustomizer::class,
            Customisations\ModPostsTaxonomyFiltering::class,
            Customisations\ModPostsHideTermIcons::class,
            Customisations\ChildPageLinksBelowTitle::class,
            Customisations\SectionStartPageLink::class,
            Customisations\TaxonomyTaglist::class,
            Customisations\TimelineActiveStep::class,
            Customisations\TableLayout::class,
            Customisations\SectionModuleWysiwyg::class,
            Customisations\SectionModuleGap::class,
            Customisations\RemoveAccessibilityPrintItem::class,
            Customisations\PublicHtmlCache::class,
            // REMOVE-AFTER: 2027-01-18. See ComponentStylesheetCacheBust.
            Customisations\ComponentStylesheetCacheBust::class,
            Customisations\Search::class,
            Customisations\SearchHitComponentStyles::class,
            Customisations\SearchRekaiTips::class,
            Customisations\QuickSearchRekaiQuestions::class,
            Customisations\SearchEventNextDate::class,
            Customisations\ExcludePastEventsFromSearch::class,
            Customisations\ExcludeUploadMimeTypes::class,
            // Reviewed at the source event site; retain these handlers for possible reuse.
            // Customisations\ExternalContent\SubsiteImportReview::class,
            // Customisations\ExternalContent\SubsiteImportReviewList::class,
            // Customisations\ExternalContent\SubsiteImportReviewChanges::class,
        ];

        foreach ($classes as $class) {
            if (class_exists($class)) {
                $this->instances[] = new $class();
            }
        }
    }

    /**
     * @param class-string $className
     */
    public function getInstance(string $className): ?object
    {
        foreach ($this->instances as $instance) {
            if ($instance instanceof $className) {
                return $instance;
            }
        }

        return null;
    }
}
