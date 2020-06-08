<?php

namespace HiroTeam\pnjtrade;

#██╗░░██╗██╗██████╗░░█████╗░████████╗███████╗░█████╗░███╗░░░███╗
#██║░░██║██║██╔══██╗██╔══██╗╚══██╔══╝██╔════╝██╔══██╗████╗░████║
#███████║██║██████╔╝██║░░██║░░░██║░░░█████╗░░███████║██╔████╔██║
#██╔══██║██║██╔══██╗██║░░██║░░░██║░░░██╔══╝░░██╔══██║██║╚██╔╝██║
#██║░░██║██║██║░░██║╚█████╔╝░░░██║░░░███████╗██║░░██║██║░╚═╝░██║
#╚═╝░░╚═╝╚═╝╚═╝░░╚═╝░╚════╝░░░░╚═╝░░░╚══════╝╚═╝░░╚═╝╚═╝░░░░░╚═╝

use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\event\Listener;
use pocketmine\item\Item;
use pocketmine\Player;
use pocketmine\plugin\PluginBase;
use pocketmine\utils\Config;


class PNJTrade extends PluginBase implements Listener
{

    public $config;
    public $name = [];
    public $playerG = [];
    public $PnjG = [];

    public function onEnable()
    {
        $this -> getServer() -> getPluginManager() -> registerEvents($this, $this);
        @mkdir($this -> getDataFolder());
        if (! file_exists($this -> getDataFolder() . "config.yml")) {
            $this -> saveResource('config.yml');
        }
        $this -> config = new Config($this -> getDataFolder() . "config.yml", Config::YAML);
       
    }
    public function getAllAdd(): array
    {
        $all = $this -> config -> getAll()["add"];
        return $all;
    }
    public function getItem(array $item, $number): Item
    {
        $result = Item ::get($item[0], $item[1], $number);
        return $result;
    }
    public function CountPlayerItem(array $item, Player $player): int
    {
        $result = Item::get($item[0], $item[1]);
        $inventory = $player -> getInventory();
        $number = 0;
        foreach ($inventory -> getContents() as $slot => $item) {
            if ($item -> getId() === $result -> getId() and $item -> getDamage() === $result -> getDamage()) {
                $number = $number + $item -> getCount();
            }
        }
        return $number;
    }
    public function getAmount(array $item, Player $player): int
    {
        $result = Item::get($item[0], $item[1]);
        $inventory = $player -> getInventory();
        $number = 0;
        foreach ($inventory -> getContents() as $slot => $item) {
            if ($item -> getId() === $result -> getId() and $item -> getDamage() === $result -> getDamage()) {
                $number = $number + $item -> getCount();
            }
        }
        return $number;
    }

    public function OpenTradeListUI($player)
    {
        $api = $this->getServer()->getPluginManager()->getPlugin("FormAPI");
        $form = $api -> createSimpleForm(function (Player $player, $data = null) {
            $target = $data;

            if ($target === null) {
                return true;
            }
            foreach ($this -> getAllAdd() as $name => $result) {
                if ($name === $target) {
                    $items = $result["playergive"];
                }
            }
            if ($this -> CountPlayerItem($items, $player) === 0 or $this -> CountPlayerItem($items, $player) < $items[2]) {
                $player -> sendMessage($this -> config -> get("noitem"));
                return true;
            }
            $this -> name[$player -> getName()] = $target;
            $this -> OpenTradeUI($player);

        });
        $form -> setTitle($this -> config -> get("title"));
        $form -> setContent($this -> config -> get("itemlisttext"));

        foreach ($this->getAllAdd() as $name => $result) {

            $form -> addButton($result["button"], -1, "", $name);
        }
        $form -> sendToPlayer($player);
        return $form;
    }
    public function OpenTradeUI($player)
    {
        $api = $this->getServer()->getPluginManager()->getPlugin("FormAPI");
        $form = $api -> createCustomForm(function (Player $player, array $data = null) {
            $result = $data[0];
            if ($result === null) {
                return true;
            }
            $player -> getInventory() -> removeItem($this -> getItem($this -> playerG[$player -> getName()],  $this->playerG[$player -> getName()][2] * $data[1]));
            $player->getInventory()->addItem($this -> getItem($this -> PnjG[$player -> getName()],  $this->PnjG[$player -> getName()][2] * $data[1]));
            $player -> sendMessage($this->config->get("succestrade"));
            unset($this -> name[$player -> getName()]);
            unset($this -> playerG[$player -> getName()]);
            unset($this -> PnjG[$player -> getName()]);
        });
        foreach($this->getAllAdd() as $name => $result){
            if($name === $this ->name[$player -> getName()]){
                $list[] = $name;
                $playergive = $result["playergive"];
                $pnjgive = $result["pnjgive"];
                $text = $result["openuitext"];
                $this->playerG[$player->getName()] = $playergive;
                $this->PnjG[$player->getName()] = $pnjgive;
            }
        }
        $form -> setTitle($this -> config -> get("title"));
        $form -> addDropdown($text, $list);
        $form -> addSlider($this -> config -> get("numberofitem"), 0, intval($this -> CountPlayerItem($playergive, $player) / $playergive[2]), 1);
        $form -> sendToPlayer($player);
        return $form;
    }

    public function onCommand(CommandSender $sender, Command $command, string $label, array $args): bool
    {
        if ($command -> getName() === "pnjtrade") {
            if ($sender instanceof Player) {
                $this -> OpenTradeListUI($sender);
                return true;
            }
            return false;
        }
        return false;
    }
}