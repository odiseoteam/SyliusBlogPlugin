@browsing_the_blog
Feature: Browsing the blog
    In order to find articles worth reading
    As a Visitor
    I want to browse the articles of the blog by date, category, tag and author

    Background:
        Given the store operates on a single channel in "United States"

    @ui
    Scenario: Seeing the latest articles first
        Given the blog has an article "Brewing guide" published on "2026-03-10"
        And the blog has an article "Tea time" published on "2026-05-20"
        And the blog has an article "Secret recipe"
        When I browse the blog
        Then I should see 2 articles
        And the first article should be "Tea time"
        And I should not see the article "Secret recipe"

    @ui
    Scenario: Seeing the featured articles at the top of the blog
        Given the blog has an article "Brewing guide" published on "2026-03-10"
        And the blog has an article "Tea time" published on "2026-05-20"
        And the "Brewing guide" article is featured
        When I browse the blog
        Then I should see the featured article "Brewing guide"
        And I should see 1 article
        And the first article should be "Tea time"

    @ui
    Scenario: Seeing the featured articles only on the first page
        Given the blog of the "United States" channel lists 1 articles per page
        And the blog has an article "Brewing guide" published on "2026-03-10"
        And the blog has an article "Tea time" published on "2026-05-20"
        And the blog has an article "Cold brew" published on "2026-06-02"
        And the "Brewing guide" article is featured
        When I browse the blog
        Then I should see the featured article "Brewing guide"
        And the first article should be "Cold brew"
        When I go to the page 2
        Then I should not see featured articles
        And the first article should be "Tea time"

    @ui
    Scenario: Finding a featured article in its category
        Given the blog has a category "Coffee"
        And the blog has a published article "Brewing guide"
        And the "Brewing guide" article is in the "Coffee" category
        And the "Brewing guide" article is featured
        When I browse the "Coffee" category
        Then I should not see featured articles
        And I should see the article "Brewing guide"

    @ui
    Scenario: Going through the pages of the blog
        Given the blog of the "United States" channel lists 2 articles per page
        And the blog has an article "Brewing guide" published on "2026-03-10"
        And the blog has an article "Tea time" published on "2026-05-20"
        And the blog has an article "Cold brew" published on "2026-06-02"
        When I browse the blog
        Then I should see 2 articles
        When I go to the page 2
        Then I should see 1 article
        And the first article should be "Brewing guide"

    @ui
    Scenario: Browsing a category with its subcategories
        Given the blog has a category "Coffee"
        And the "Coffee" category has a subcategory "Espresso"
        And the blog has a published article "Brewing guide"
        And the "Brewing guide" article is in the "Coffee" category
        And the blog has a published article "Ristretto"
        And the "Ristretto" article is in the "Espresso" category
        And the blog has a published article "Tea time"
        When I browse the "Coffee" category
        Then I should see 2 articles
        And I should see the article "Brewing guide"
        And I should see the article "Ristretto"

    @ui
    Scenario: Browsing a tag
        Given the blog has a tag "Hot drinks"
        And the blog has a published article "Brewing guide"
        And the "Brewing guide" article is tagged with "Hot drinks"
        And the blog has a published article "Cold brew"
        When I browse the "Hot drinks" tag
        Then I should see 1 article
        And I should see the article "Brewing guide"

    @ui
    Scenario: Browsing the articles of an author
        Given the blog has an author "Jane Doe"
        And the blog has a published article "Brewing guide"
        And the "Brewing guide" article is signed by "Jane Doe"
        And the blog has a published article "Tea time"
        When I browse the articles of "Jane Doe"
        Then I should see the author "Jane Doe"
        And I should see 1 article
        And I should see the article "Brewing guide"

    @ui
    Scenario: Browsing the articles of a month
        Given the blog has an article "Brewing guide" published on "2026-03-10"
        And the blog has an article "Tea time" published on "2026-05-20"
        When I browse the archive of "2026-05"
        Then I should see 1 article
        And I should see the article "Tea time"

    @ui
    Scenario: Finding the categories, tags and months in the sidebar
        Given the blog has a category "Coffee"
        And the blog has a tag "Hot drinks"
        And the blog has an article "Brewing guide" published on "2026-03-10"
        And the "Brewing guide" article is in the "Coffee" category
        And the "Brewing guide" article is tagged with "Hot drinks"
        When I browse the blog
        Then the sidebar should link to the "Coffee" category
        And the sidebar should link to the "Hot drinks" tag
        And the sidebar should list 1 article in "March 2026"

    @ui
    Scenario: Seeing the description of the blog
        Given the blog of the "United States" channel is described as "Notes from our roastery."
        When I browse the blog
        Then I should see "Notes from our roastery." about the blog

    @ui
    Scenario: Not finding the blog of a channel where it is disabled
        Given the blog of the "United States" channel is disabled
        And the blog has a published article "Brewing guide"
        When I try to browse the blog
        Then I should not find it
        When I try to read the "Brewing guide" article
        Then I should not find it

    @ui
    Scenario: Not finding a category that does not exist
        When I try to browse the "Nowhere" category
        Then I should not find it

    @ui
    Scenario: Reaching the blog from the menu of the store
        Given the store classifies its products as "Category" with "category" code
        And the "Category" taxon has child taxon "Mugs"
        When I visit the store
        Then the menu should link to the blog
