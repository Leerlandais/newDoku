<?php

namespace Controllers;

use Controllers\Abstract\AbstractController;
use Factory\ManagerFactory;
use model\Manager\AdminManager;
use model\Manager\CluesManager;
use model\Manager\CommentManager;
use model\Manager\ConnectionManager;
use model\Manager\DokuManager;
use model\Manager\SearchManager;
use model\Mapping\DokuDokusMapping;
use Twig\Environment;

class GeneralController extends Abstract\AbstractController
{
    private DokuManager $dokuManager;
    private ConnectionManager $connectionManager;
    private AdminManager $adminManager;
    private CluesManager $cluesManager;
    private SearchManager $searchManager;
    private CommentManager $commentManager;

    public function __construct(Environment $twig, ManagerFactory $managerFactory)
    {
        parent::__construct($twig, $managerFactory);
        $this->dokuManager = $this->getManager(DokuManager::class);
        $this->connectionManager = $this->getManager(ConnectionManager::class);
        $this->adminManager = $this->getManager(AdminManager::class);
        $this->cluesManager = $this->getManager(CluesManager::class);
        $this->searchManager = $this->getManager(SearchManager::class);
        $this->commentManager = $this->getManager(CommentManager::class);
    }

    public function viewAll(array $getParams): void
    {
        global $sessionRole, $systemMessage, $sessionExpiresAt;

        $ip = $_SERVER['REMOTE_ADDR'];
        $this->checkIpForBan($ip);
        if (!isset($_SESSION["viewAll_logged"])) {
            $ip = $ip == "::1" ? "localhost" : $ip;
            //     if($ip !== MAIN_IP) {
            $this->connectionManager->logConnection($ip, "View All");
            $_SESSION["viewAll_logged"] = true;
            //      }
        }
        $pageCounter = $this->intClean($_GET["pageCounter"] ?? 1);
        $puzzleCount = $this->dokuManager->getPuzzleCount();
        $puzzles = $this->dokuManager->getAllPuzzles($pageCounter);
        $totalTime = $this->dokuManager->getTotalTime();
        echo $this->twig->render("public/public.viewAll.html.twig", [
            "sessionRole" => $sessionRole,
            "systemMessage" => $systemMessage,
            "puzzles" => $puzzles,
            "totalTime" => $totalTime,
            "puzzleCount" => $puzzleCount,
            "pageCounter" => $pageCounter,
            "sessionExpiresAt" => $sessionExpiresAt,
            "location" => "viewAll"
        ]);
    }

    public function getPrevious(array $getParams): void
    {

        global $systemMessage, $sessionRole, $sessionExpiresAt;
        $ip = $_SERVER['REMOTE_ADDR'];
        $this->checkIpForBan($ip);
        $offset = null;
        if (isset($getParams["date"])) {
            $offset = $this->intClean($getParams["date"]);
        }

        $requestedDate = date("Y-m-d", strtotime("- $offset day"));
        $solvedPuzzles = $this->dokuManager->getLatestPuzzles($offset);
        $totalTime = $this->dokuManager->getTotalTime(true, $requestedDate);

        echo $this->twig->render('public/public.index.html.twig', [
            "systemMessage" => $systemMessage,
            "sessionRole" => $sessionRole,
            "csrfToken" => $this->csrfToken,
            "puzzles" => $solvedPuzzles,
            "location" => "home",
            "totalTime" => $totalTime,
            "sessionExpiresAt" => $sessionExpiresAt,
            "currentDateOffset" => $offset,
        ]);
    }

    public function findDoku(): void
    {
        global $sessionRole, $systemMessage, $sessionExpiresAt;
        $ip = $_SERVER['REMOTE_ADDR'];
        $this->checkIpForBan($ip);
        if (!isset($_SESSION["findDoku_logged"])) {
            $ip = $ip == "::1" ? "localhost" : $ip;
            //  if($ip !== MAIN_IP) {
            $this->connectionManager->logConnection($ip, "Find Doku");
            $_SESSION["findDoku_logged"] = true;
            //  }
        }
        $setters = $this->dokuManager->getAllSetters();
        $variants = $this->dokuManager->getAllVariants();
        $variantCounter = $this->dokuManager->countPuzzlesByVariant();
        $puzzleCount = $this->dokuManager->getPuzzleCount();
        $counts = [];

        foreach ($variantCounter as $row) {
            $counts[$row['doku_variant']] = $row['count'];
        }

// Set the count on each mapping object
        foreach ($variants as $variant) {
            $variantId = $variant->getVariantId();

            $variant->setVariantCount($counts[$variantId] ?? 0);
        }


        if (isset($_POST["unset:searchPuzzles"])) {
            $cleanedData = $this->preparePostData($_POST);
            $possibleSearchParams = [
                "doku_title" =>$cleanedData["doku_title"] ?? null,
                "doku_setter_id" => $cleanedData["doku_setter_id"] ?? null,
                "doku_duration" => $cleanedData["doku_duration"] ?? null,
                "doku_stars" => $cleanedData["doku_stars"] ?? null,
                "doku_start" => $cleanedData["doku_start"] ?? null,
                "doku_end" => $cleanedData["doku_end"] ?? null,
                "variant_ids" => $cleanedData["variant_id"] ?? null,
            ];
            $actualSearchParams = [];
            $searchResults = [];
            foreach ($possibleSearchParams as $key => $value) {
                if(!empty($value)) $actualSearchParams[] = [$key, $value];
            }
            foreach ($actualSearchParams as $searchParam) {
                $searchResults[$searchParam[0]] = $this->searchManager->runSearch($searchParam);
            }


            echo $this->twig->render("public/public.searchResults.html.twig", [
                "sessionRole" => $sessionRole,
                "systemMessage" => $systemMessage,
                "csrfToken" => $this->csrfToken,
                "puzzles" => $searchResults,
                "sessionExpiresAt" => $sessionExpiresAt,
                "searchOptions" => $possibleSearchParams,
            ]);
            exit();


        }

        echo $this->twig->render("public/public.searchPuzzles.html.twig", [
            "sessionRole" => $sessionRole,
            "systemMessage" => $systemMessage,
            "csrfToken" => $this->csrfToken,
            "setters" => $setters,
            "variants" => $variants,
            "sessionExpiresAt" => $sessionExpiresAt,
            "puzzleCount" => $puzzleCount,

        ]);
    }


    public function showDetails(array $getParams): void
    {
        global $systemMessage, $sessionRole, $sessionExpiresAt;
        if (!isset($getParams["id"]) || !is_numeric($getParams["id"])) {
            header("Location: ?route=home");
            exit();
        }
        $id = $this->intClean($getParams["id"]);
        $ip = $_SERVER['REMOTE_ADDR'];
        $this->checkIpForBan($ip);
        $ip = $ip == "::1" ? "localhost" : $ip;
        if ($ip !== MAIN_IP) {
            $this->connectionManager->logConnection($ip, "Puzzle :" . $id);
            $this->dokuManager->incrementViewCount($id);
        }
        $puzzle = $this->dokuManager->getPuzzleById($id);
        $variants = $this->dokuManager->getAllVariants();
        $averageTime = $this->dokuManager->getAverageTime();
        if (isset($_FILES["fileToUpload"])) {
            /*
             * Handles the uploading of a new Logo
             */
            $file = $_FILES["fileToUpload"];
            $uploadImage = $this->adminManager->uploadImage($file);
            if ($uploadImage) {
                $filePath = pathinfo($_FILES["fileToUpload"]["name"], PATHINFO_FILENAME);
                $altText = $this->standardClean($_POST["altText"]);
                $insertInfo = [
                    "doku_id" => $id,
                    "img_location" => $filePath,
                    "img_alt" => $altText,
                ];
                $this->adminManager->addImageToDatabase($insertInfo);

            }
            header("Location: ?route=showDetails&id=$id");
            exit();

        } elseif (isset($_POST["unset:addClue"])) {
            $this->verifyCsrfToken($this->simpleTrim($_POST["csrf:csrf_token"]));
            $cleanedData = $this->preparePostData($_POST);
            $addClue = $this->adminManager->addClue($cleanedData);
            $_SESSION["systemMessage"] = $addClue ? "Clue added" : "Clue not added";
            header("Location: ?route=showDetails&id=$id");
            exit();
        } elseif (isset($_POST["unset:updateStars"])) {
            $this->verifyCsrfToken($this->simpleTrim($_POST["csrf:csrf_token"]));
            $cleanedData = $this->preparePostData($_POST);
            $cleanedData["doku_id"] = $id;
            $this->adminManager->updateStars($cleanedData);
            header("Location: ?route=showDetails&id=$id");
            exit();
        } elseif (isset($_POST["unset:incrementSolve"])) {
            $this->verifyCsrfToken($this->simpleTrim($_POST["csrf:csrf_token"]));
            $puzzleId = $this->intClean($_POST["unset:incrementSolve"]);
            $this->adminManager->incrementSolve($puzzleId);
            header("Location: ?route=showDetails&id=$puzzleId");
        } elseif (isset($_POST["unset:addComment"])) {

            $this->verifyCsrfToken($this->simpleTrim($_POST["csrf:csrf_token"]));
            $cleanedData = $this->preparePostData($_POST);
            $addComment = $this->commentManager->addComment($cleanedData);
            $_SESSION["systemMessage"] = $addComment ? "Comment added" : "Comment not added";
            header("Location: ?route=showDetails&id=$id");
            exit();
        }elseif (isset($_POST["unset:deleteImage"])) {
            $this->verifyCsrfToken($this->simpleTrim($_POST["csrf:csrf_token"]));
            $cleanedData = $this->preparePostData($_POST);
            $deleteId = $cleanedData["doku_id"];
            $deleteImage = $this->adminManager->deleteImage($deleteId);
            $_SESSION["systemMessage"] = $deleteImage ? "Image deleted" : "Image not deleted";
            header("Location: ?route=showDetails&id=$id");
            exit();
        }


        $dokuClues = $this->cluesManager->getDokuClues($id);
        $dokuComments = $this->commentManager->getDokuComments($id);
        echo $this->twig->render('public/public.showDetails.html.twig', [
            "systemMessage" => $systemMessage,
            "sessionRole" => $sessionRole,
            "csrfToken" => $this->csrfToken,
            "location" => "test",
            "sessionExpiresAt" => $sessionExpiresAt,
            "puzzle" => $puzzle,
            "variants" => $variants,
            "clues" => $dokuClues,
            "averageTime" => $averageTime,
            "comments" => $dokuComments,
        ]);
    }

    public function getVariant(array $getParams): void
    {
        global $systemMessage, $sessionRole, $sessionExpiresAt;
        if (!isset($getParams["id"]) || !is_numeric($getParams["id"])) {
            header("Location: ?route=home");
            exit();
        }
        $ip = $_SERVER['REMOTE_ADDR'];
        $this->checkIpForBan($ip);
        $id = $this->intClean($getParams["id"]);

        $puzzles["byVariant"] = $this->searchManager->getPuzzlesByVariantId($id);

        echo $this->twig->render('public/public.searchResults.html.twig', [
            "systemMessage" => $systemMessage,
            "sessionRole" => $sessionRole,
            "csrfToken" => $this->csrfToken,
            "puzzles" => $puzzles,
            "foundPuzzles" => true,
            "sessionExpiresAt" => $sessionExpiresAt,
        ]);

    }

    public function showVariantRules(): void
    {
        global $systemMessage, $sessionRole, $sessionExpiresAt;
        $ip = $_SERVER['REMOTE_ADDR'];
        $this->checkIpForBan($ip);
        if (!isset($_SESSION["variant_logged"])) {
            $ip = $ip == "::1" ? "localhost" : $ip;
            if ($ip !== MAIN_IP) {
                $this->connectionManager->logConnection($ip, "Variant Rules");
            }
            $_SESSION["variant_logged"] = true;
        }
        $variants = $this->dokuManager->getAllVariants();
        echo $this->twig->render('public/public.showVariantRules.html.twig', [
            "systemMessage" => $systemMessage,
            "sessionRole" => $sessionRole,
            "variants" => $variants,
            "sessionExpiresAt" => $sessionExpiresAt,
        ]);
    }

    public function getRandomPuzzle(): void
    {
        global $systemMessage, $sessionRole, $sessionExpiresAt;
        $ip = $_SERVER['REMOTE_ADDR'];
        $this->checkIpForBan($ip);
        if (!isset($_SESSION["random_logged"])) {
            $ip = $ip == "::1" ? "localhost" : $ip;
            if ($ip !== MAIN_IP) {
                $this->connectionManager->logConnection($ip, "Random Puzzle");
            }
            $_SESSION["random_logged"] = true;
        }
        $totalAllowed = $this->dokuManager->getPuzzleCount();

        $puzzleId = rand(1, $totalAllowed);
        header("Location: ?route=showDetails&id=$puzzleId");
        exit();
    }



    public function searchByStars(array $getParams): void
    {
        global $systemMessage, $sessionRole, $sessionExpiresAt;
        $stars = $this->intClean($getParams["count"] ?? 1);
        $puzzles["byStars"] = $this->searchManager->getPuzzleByStars($stars);
        echo $this->twig->render('public/public.searchResults.html.twig', [
            "systemMessage" => $systemMessage,
            "sessionRole" => $sessionRole,
            "puzzles" => $puzzles,
            "sessionExpiresAt" => $sessionExpiresAt,
        ]);
    }
}