@showing_articles_in_the_store
Feature: Showing articles in other pages of the store
    In order to bring shoppers to the blog
    As a Store Owner
    I want to show articles of the blog in any page of the store

    Background:
        Given the store operates on a single channel in "United States"

    @ui
    Scenario: Seeing the latest and the featured articles
        Given the blog has an article "Brewing guide" published on "2026-03-10"
        And the blog has an article "Tea time" published on "2026-05-20"
        And the blog has an article "Secret recipe"
        And the "Brewing guide" article is featured
        When I visit the store
        Then the latest articles of the blog should be "Tea time" and "Brewing guide"
        And the featured articles of the blog should be "Brewing guide"

    @ui
    Scenario: Seeing the articles of a category and of a tag
        Given the blog has a category "Coffee"
        And the "Coffee" category has a subcategory "Espresso"
        And the blog has a tag "Hot drinks"
        And the blog has an article "Brewing guide" published on "2026-03-10"
        And the "Brewing guide" article is in the "Coffee" category
        And the blog has an article "Ristretto" published on "2026-04-10"
        And the "Ristretto" article is in the "Espresso" category
        And the blog has an article "Tea time" published on "2026-05-20"
        And the "Tea time" article is tagged with "Hot drinks"
        When I visit the store
        Then the articles of the "Coffee" category should be "Ristretto" and "Brewing guide"
        And they should link to the "Coffee" category
        And the articles tagged with "Hot drinks" should be "Tea time"

    @ui
    Scenario: Not showing a category the blog does not have
        Given the blog has an article "Brewing guide" published on "2026-03-10"
        When I visit the store
        Then the store should show no articles of the "Coffee" category

    @ui
    Scenario: Not showing articles where the blog is disabled
        Given the blog of the "United States" channel is disabled
        And the blog has an article "Brewing guide" published on "2026-03-10"
        And the "Brewing guide" article is featured
        When I visit the store
        Then the store should show no articles of the blog
