<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\GuestList;
use App\Support\Settings;
use Illuminate\View\View;
use OpenSpout\Common\Entity\Cell\EmptyCell;
use OpenSpout\Common\Entity\Cell\NumericCell;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class GuestListController extends Controller
{
    public function __construct(private readonly GuestList $list, private readonly Settings $settings) {}

    public function print(string $view): View
    {
        return view('admin.guest-list-print', [
            'settings' => $this->settings,
            'guests' => $view === 'abecedno' ? $this->list->alphabetical() : null,
            'groups' => $view === 'stolovi' ? $this->list->byTable() : null,
        ]);
    }

    public function excel(string $view): BinaryFileResponse
    {
        $path = tempnam(sys_get_temp_dir(), 'popis');
        $options = new Options;
        $options->setColumnWidth(24, 1, 2);
        $options->setColumnWidth(30, 3);
        $writer = new Writer($options);
        $writer->openToFile($path);
        $writer->getCurrentSheet()->setName($view === 'abecedno' ? 'Abecedno' : 'Po stolovima');

        $view === 'abecedno' ? $this->writeAlphabetical($writer) : $this->writeByTable($writer);
        $writer->close();

        return response()->download($path, "popis-gostiju-{$view}.xlsx", [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend();
    }

    private function writeAlphabetical(Writer $writer): void
    {
        $writer->addRow($this->row(['Prezime', 'Ime', 'Naziv stola', 'Broj stola'], $this->bold()));

        foreach ($this->list->alphabetical() as $guest) {
            $table = $guest->weddingTable;
            $writer->addRow($this->row([$guest->last_name, $guest->first_name, $table ? $table->name : 'Neraspoređen', $table?->number]));
        }
    }

    private function writeByTable(Writer $writer): void
    {
        foreach ($this->list->byTable() as $group) {
            $count = $group['guests']->count().($group['capacity'] ? '/'.$group['capacity'] : '');
            $writer->addRow($this->row([$group['title'], $count], $this->bold()));

            foreach ($group['guests'] as $guest) {
                $writer->addRow($this->row([$guest->last_name, $guest->first_name]));
            }

            $writer->addRow($this->row([null]));
        }
    }

    /** Tekst se uvijek zapisuje kao tekst, pa ime koje počinje znakom "=" ne može postati formula. */
    private function row(array $values, ?Style $style = null): Row
    {
        return new Row(array_map(fn ($value) => match (true) {
            $value === null => new EmptyCell(null, $style),
            is_int($value) => new NumericCell($value, $style),
            default => new StringCell($value, $style),
        }, $values));
    }

    private function bold(): Style
    {
        return (new Style)->setFontBold();
    }
}
