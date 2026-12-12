@reading_articles
Feature: Reading articles
    In order to discover the products of the store
    As a Visitor
    I want to read the published articles, with the products, images, callouts and questions they show

    Background:
        Given the store operates on a single channel in "United States"
        And the store has a product "Coffee mug"
        And the blog has a published article "Brewing guide"
        And the "Brewing guide" article shows the product "Coffee mug"

    @ui
    Scenario: Seeing a product inside an article
        When I read the "Brewing guide" article
        Then I should see the product "Coffee mug" in it

    @ui
    Scenario: Not seeing a product that is no longer sold
        Given the product "Coffee mug" has been disabled
        When I read the "Brewing guide" article
        Then I should not see the product "Coffee mug" in it

    @ui
    Scenario: Seeing an image inside an article
        Given the "Brewing guide" article shows the image "mugs.jpg" described as "Two mugs of coffee"
        When I read the "Brewing guide" article
        Then I should see the image "Two mugs of coffee" in it

    @ui
    Scenario: Seeing a gallery inside an article
        Given the "Brewing guide" article shows a gallery of "mugs.jpg" and "ford.jpg"
        When I read the "Brewing guide" article
        Then I should see a gallery of 2 images in it

    @ui
    Scenario: Seeing a callout inside an article
        Given the "Brewing guide" article shows the warning "Use filtered water."
        When I read the "Brewing guide" article
        Then I should see the warning "Use filtered water." in it

    @ui
    Scenario: Seeing the frequently asked questions of an article
        Given the "Brewing guide" article answers "How long does it brew?" with "Four minutes."
        When I read the "Brewing guide" article
        Then I should see the question "How long does it brew?" answered with "Four minutes." in it

    @ui
    Scenario: Not finding a draft
        Given the blog has an article "Tea time"
        When I try to read the "Tea time" article
        Then I should not find it

    @ui
    Scenario: Not finding an archived article
        Given the blog has an archived article "Tea time"
        When I try to read the "Tea time" article
        Then I should not find it

    @ui
    Scenario: Not finding an article of another channel
        Given the store also operates on another channel named "Mobile"
        And the blog has a published article "Tea time" in the "Mobile" channel
        When I try to read the "Tea time" article in the "United States" channel
        Then I should not find it

    @ui
    Scenario: Reading a scheduled article once its date comes
        Given it is "2026-06-01 10:00" now
        And the blog has an article "Tea time" scheduled for "2026-06-15 09:00"
        When I try to read the "Tea time" article
        Then I should not find it
        When it is "2026-06-15 09:00" now
        And I read the "Tea time" article
        Then I should be reading "Tea time"

    @ui
    Scenario: Seeing who wrote an article and how it is classified
        Given the blog has an author "Jane Doe"
        And the "Brewing guide" article is signed by "Jane Doe"
        And the blog has a category "Coffee"
        And the main category of the "Brewing guide" article is "Coffee"
        And the blog has a tag "Hot drinks"
        And the "Brewing guide" article is tagged with "Hot drinks"
        When I read the "Brewing guide" article
        Then I should see it was written by "Jane Doe"
        And I should see it is in the "Coffee" category
        And I should see it is tagged with "Hot drinks"

    @ui
    Scenario: Jumping to the sections of a long article
        Given the "Brewing guide" article has the sections "Grind", "Water" and "Time"
        When I read the "Brewing guide" article
        Then the table of contents should list "Grind", "Water" and "Time"
        And each entry of the table of contents should lead to its section

    @ui
    Scenario: Not seeing a table of contents in a short article
        Given the "Brewing guide" article has the sections "Grind" and "Water"
        When I read the "Brewing guide" article
        Then I should not see a table of contents

    @ui
    Scenario: Sharing an article
        When I read the "Brewing guide" article
        Then I should be able to share it on WhatsApp, X, LinkedIn, Facebook and by email
        But I should not be able to share it on Pinterest

    @ui
    Scenario: Sharing an article with an image on Pinterest
        Given the "Brewing guide" article has the "mugs.jpg" image
        When I read the "Brewing guide" article
        Then I should be able to share it on Pinterest

    @ui @javascript
    Scenario: Copying the link of an article
        When I read the "Brewing guide" article
        And I copy its link
        Then I should be told the link was copied

    @ui
    Scenario: Finding the latest articles after reading one
        Given the blog has an article "Tea time" published on "2026-05-20"
        And the blog has an article "Cold brew" published on "2026-06-02"
        And the blog has an article "Iced latte" published on "2026-04-01"
        And the blog has an article "Mocha" published on "2026-03-01"
        When I read the "Brewing guide" article
        Then I should see the latest articles "Cold brew", "Tea time" and "Iced latte"

    @ui
    Scenario: Not seeing the latest articles when there is no other
        When I read the "Brewing guide" article
        Then I should not see the latest articles

    @ui
    Scenario: Seeing a grid of products inside an article
        Given the store has a product "Tea cup"
        And the store has a product "Teapot"
        And the "Brewing guide" article shows the products "Teapot", "Coffee mug" and "Tea cup"
        When I read the "Brewing guide" article
        Then I should see a grid of the products "Teapot", "Coffee mug" and "Tea cup" in it

    @ui
    Scenario: Not seeing the products of a grid that are no longer sold
        Given the store has a product "Tea cup"
        And the "Brewing guide" article shows the products "Coffee mug" and "Tea cup"
        And the product "Tea cup" has been disabled
        When I read the "Brewing guide" article
        Then I should see a grid of the product "Coffee mug" in it

    @ui
    Scenario: Seeing the products of a taxon inside an article
        Given the store classifies its products as "Mugs" and "Teapots"
        And the product "Coffee mug" belongs to taxon "Mugs"
        And the store has a product "Teapot"
        And the product "Teapot" belongs to taxon "Teapots"
        And the "Brewing guide" article shows 4 products of the "Mugs" taxon
        When I read the "Brewing guide" article
        Then I should see a grid of the product "Coffee mug" in it

    @ui
    Scenario: Seeing products in a carousel
        Given the store has a product "Tea cup"
        And the "Brewing guide" article shows the products "Coffee mug" and "Tea cup" in a carousel
        When I read the "Brewing guide" article
        Then I should see a carousel of the products "Coffee mug" and "Tea cup" in it

    @ui
    Scenario: Following a call to action to a product
        Given the "Brewing guide" article invites to "Get your mug" at the product "Coffee mug"
        When I read the "Brewing guide" article
        Then I should see the button "Get your mug" leading to the product "Coffee mug"

    @ui
    Scenario: Not seeing a call to action to a product that is no longer sold
        Given the "Brewing guide" article invites to "Get your mug" at the product "Coffee mug"
        And the product "Coffee mug" has been disabled
        When I read the "Brewing guide" article
        Then I should not see the button "Get your mug"

    @ui
    Scenario: Following a call to action to a taxon or to an address
        Given the store classifies its products as "Mugs"
        And the "Brewing guide" article invites to "Shop mugs" at the taxon "Mugs"
        And the "Brewing guide" article invites to "Read the guide" at "https://example.com/guide"
        When I read the "Brewing guide" article
        Then I should see the button "Shop mugs" leading to the taxon "Mugs"
        And I should see the button "Read the guide" leading to "https://example.com/guide"
