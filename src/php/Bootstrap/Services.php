<?php

declare(strict_types=1);

namespace VeraTag\ExpressionEngine\Bootstrap;

use VeraTag\ExpressionEngine\Host\{NativeContext,Database,Files,VerificationFiles};
use VeraTag\ExpressionEngine\Domain\SnapshotDecoder;
use VeraTag\ExpressionEngine\Persistence\{SettingsRepository,SnapshotRepository,DictionaryRepository,ContentRepository,IssueAggregator,Transaction,SiteLock,JobRepository,RendererRepository,ReceiptRepository};
use VeraTag\ExpressionEngine\Backend\{Backend,Client,ErrorDescriber,Compatibility};
use VeraTag\ExpressionEngine\Serving\{RendererCache,RendererReconciler,PagePayload,LanguageResolver,PlacementResolver};
use VeraTag\ExpressionEngine\Synchronization\{PullService,PushConfiguration,PushService,ResetService,Jobs};
use VeraTag\ExpressionEngine\Admin\{Dispatcher,HostSetup,ResetController};

final readonly class Services
{
    public NativeContext $host;
    public Database $db;
    public SettingsRepository $settings;
    public JobRepository $jobRepo;
    public Dispatcher $admin;
    public PushService $push;
    public Jobs $jobs;
    public PagePayload $payload;
    public ResetController $reset;
    public function __construct()
    {
        $this->host = new NativeContext();
        $this->db = new Database();
        $files = new Files();
        $verification = new VerificationFiles($this->host, $files);
        $transaction = new Transaction();
        $lock = new SiteLock($this->db);
        $decoder = new SnapshotDecoder();
        $this->settings = new SettingsRepository($this->db, $this->host);
        $this->jobRepo = new JobRepository($this->db);
        $content = new ContentRepository($this->db);
        $dictionary = new DictionaryRepository($this->db);
        $snapshots = new SnapshotRepository($this->db, $this->settings, $dictionary, $content, $decoder, new IssueAggregator(), $transaction);
        $receipts = new ReceiptRepository($this->db);
        $rendererRepo = new RendererRepository($this->db);
        $cache = new RendererCache($this->host, $files, $rendererRepo);
        $backend = new Backend(
            new Client(),
            new ErrorDescriber(),
        );
        $renderers = new RendererReconciler($snapshots, $this->settings, $rendererRepo, $cache, $backend);
        $pull = new PullService($this->settings, $snapshots, $this->jobRepo, $lock, $decoder, $backend, $renderers);
        $reset = new ResetService($this->db, $transaction, $lock, $this->settings, $this->jobRepo, $verification, $cache);
        $this->reset = new ResetController($this->settings, $backend, $reset);
        $this->push = new PushService($this->settings, $snapshots, $dictionary, $content, $receipts, $transaction, $lock, $decoder, $renderers, $reset);
        $this->jobs = new Jobs($this->jobRepo, $pull, $renderers, $lock);
        $this->payload = new PagePayload($snapshots, $this->settings, new LanguageResolver(), new PlacementResolver(), $cache);
        $this->admin = new Dispatcher($this->settings, $snapshots, $content, $receipts, $this->jobRepo, $lock, $backend, new Compatibility($backend), $verification, $pull, new PushConfiguration($this->host, $this->settings, $backend), $renderers, new HostSetup($this->host, $files, $this->jobRepo, $cache), $this->reset);
    }
}
